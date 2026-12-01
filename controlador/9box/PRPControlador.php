<?php

require_once __DIR__ . '/../../modeloNegocio/9box/PRPNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AnioNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../util/ImportacionExcel.php';
require_once __DIR__ . '/../core/ControladorBase.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';

/**
 * Description of PRPControlador
 *
 * @author CHL007
 */
class PRPControlador extends ControladorBase {

    public function getAll() {

        $usuarioCreacion = $this->getUsuarioId();
        return PRPNegocio::create()->getAll(0, $usuarioCreacion);
    }

    public function getAllUsuarios() {
        return UsuarioNegocio::create()->getAll(2);
    }

    public function getAllAnios() {
        return AnioNegocio::create()->getAll();
    }

    public function save() {
        $anioId = $this->getParametro("anio_id");
        $usuarioId = $this->getParametro("usuario");
        $valor = $this->getParametro("valor");
        $usuarioCreacion = $this->getUsuarioId();

        $this->setCommitTransaction();
        $this->setMensajeEmergente(PRPNegocio::create()->save($anioId, $usuarioId, $valor, 1, $usuarioCreacion));
    }

    public function delete() {
        $id = $this->getParametro("id");
        $this->setMensajeEmergente(PRPNegocio::create()->delete($id));
    }

    public function importPRP() {
        $error_xml = false;
        $file = $this->getParametro("file");
        $usuarioCreacion = $this->getUsuarioId();

        $decode = Util::base64ToImage($file);

        $direccion = __DIR__ . '/../../util/formatos/subida.xlsx';
        if (file_exists($direccion)) {
            unlink($direccion);
        }
        file_put_contents($direccion, $decode);


        if (strlen($file) < 1)
            throw new WarningException("No se ha seleccionado ningun archivo.");
        else {
            $xml = ImportacionExcel::parseExcelToXML("formatos/subida.xlsx", $usuarioCreacion, "PRP");
//            echo $xml;
            $result = PRPNegocio::create()->importPRP($xml, $usuarioCreacion);
            $errores = "";
            if (is_array($result)) {
                foreach ($result as $array) {
                    if (array_key_exists("cause", $array))
                        $errores .= "<li>Fila " . $array["row"] . ": " . $array["cause"] . "</li>";
                }
            }
            if ($errores !== "") {
                $errores = "No fue posible importar una o varias filas: <br><ul>$errores</ul>";
                throw new WarningException($errores);
            }
//            else {
//                $this->setMensajeEmergente("OK");
//            }
        }
    }

    // nuevas funciones

    public function obtenerConfiguracionesIniciales() {
        $respuesta = PeriodoNegocio::create()->obtenerPeriodosActivos();
        return $respuesta;
    }

    public function obtenerConfiguracionesInicialesPeriodoPrueba() {
        $usuarioId = $this->getUsuarioId();
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = PRPNegocio::create()->obtenerConfiguracionesInicialesPeriodoPrueba($usuarioId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function guardarEvaluacionPeriodoPrueba() {
        $usuarioId = $this->getUsuarioId();
        $tipoEvaluacionId = $this->getParametro('tipoEvaluacion');
        $respuesta = PRPNegocio::create()->guardarEvaluacionPeriodoPrueba($usuarioId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerParticipantesEnPeriodoPruebaXPeriodo() {
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PRPNegocio::create()->obtenerParticipantesEnPeriodoPruebaXPeriodo($periodoId);
        return $respuesta;
    }

    public function obtenerParticipantesXPeriodo() {
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PRPNegocio::create()->obtenerParticipantesXPeriodo($periodoId);
        return $respuesta;
    }

    public function obtenerComposicionPeriodo() {
        return PRPNegocio::create()->obtenerComposicionPeriodo($this->getParametro('periodoId'));
    }

    public function obtenerNoRegistradosXPeriodo() {
        $respuesta = new stdClass();
        $periodoId = $this->getParametro('periodoId');
        $respuesta->colaboradores = PRPNegocio::create()->obtenerNoRegistradosXPeriodo($periodoId);
        $respuesta->periodoId = PeriodoNegocio::create()->obtenerPeriodoActivo();
        return $respuesta;
    }

    public function activarUsuario() {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $participanteId = $this->getParametro('usuarioId');
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PRPNegocio::create()->activarUsuario($usuarioId, $periodoId, $participanteId);
        return $respuesta;
    }
    

    public function activarTodosUsuarios() {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PRPNegocio::create()->activarTodosUsuarios($usuarioId, $periodoId,
            $this->idFiltro($this->getParametro('areaId')), $this->idFiltro($this->getParametro('subAreaId')));
        return $respuesta;
    }

    public function registrarEvaluaciones() {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        $periodoId = $this->getParametro('periodoId');
        // Participantes del período que aún no tienen evaluaciones (ya no la lista de no registrados)
        $colaboradores = new stdClass();
        $colaboradores->colaboradores = PRPNegocio::create()->obtenerPendientesEvaluacion($periodoId);
        $respuesta = PRPNegocio::create()->registrarEvaluaciones($usuarioId, $colaboradores);
        return $respuesta;
    }

    /** Id de un filtro de la pantalla: vacío o -1 ("Todas") = sin filtro. */
    private function idFiltro($valor) {
        return ObjectUtil::isEmpty($valor) || (int) $valor <= 0 ? null : (int) $valor;
    }

    public function eliminarUsuario() {
        $this->setTransaction();
        $participanteId = $this->getParametro('usuarioId');
        $periodoId = $this->getParametro('periodoId');
        $respuesta = PRPNegocio::create()->eliminarUsuario($participanteId, $periodoId, $this->getUsuarioId());
        return $respuesta;
    }

}
