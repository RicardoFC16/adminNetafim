<?php

require_once __DIR__ . '/../../modelo/9box/Objetivo.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/Empresa.php';
require_once __DIR__ . '/../../modelo/9box/Participante.php';
require_once __DIR__ . '/../../modelo/9box/Area.php';
require_once __DIR__ . '/../../modelo/9box/EmailEnvioRrhh.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/../../util/EmailEnvioUtil.php';
require_once __DIR__ . '/../../util/PHPExcel/PHPExcel.php';
require_once __DIR__ . '/../../controlador/commons/tcpdf/config/lang/eng.php';
require_once __DIR__ . '/../../controlador/commons/tcpdf/tcpdf.php';
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of ObjetivoNegocio
 *
 * @author imagina014
 */
class ObjetivoNegocio extends ModeloNegocioBase
{
    private $estiloTituloReporte, $estiloTituloColumnas, $estiloBackgroundVerdeLetrasBlancasCentrado, $estiloInformacionCenterEnNegrita, $estiloInformacionDetalleCenterSinBorde, $estiloInformacionDetalleCenter, $estiloInformacionDetalleLeft, $estiloBackgroundRosadoLetrasNegras, $estiloInformacion, $estiloTituloCabecera, $estiloNumInformacion, $estiloTituloEmpresa, $estiloTituloConBorde, $estiloBackgroundRojoLetrasBlancas, $estiloBackgroundAzulLetrasBlancas, $estiloBackgroundAzulinoLetrasNegrasCentrado, $estiloBackgroundAzulLetrasBlancasCentrado;
    /**
     * 
     * @return ObjetivoNegocio
     */
    static function create()
    {
        return parent::create();
    }

    //put your code here
    public function obtenerObjetivosAnioXPeriodo($periodoId)
    {
        return Objetivo::create()->obtenerObjetivosAnioXPeriodo($periodoId);
    }

    public function obtenerObjetivosIndividuales($usuario_id)
    {
        $respuesta = Objetivo::create()->obtenerObjetivosIndividuales($usuario_id);

        return $respuesta;
    }

    public function obtenerObjetivosAreaXArea($areaId, $periodo_id)
    {
        return Objetivo::create()->obtenerObjetivosAreaXArea($areaId, $periodo_id);
    }

    public function obtenerPeriodos()
    {
        return Periodo::create()->getAll();
    }
    public function obtenerPeriodoActivo()
    {
        return Periodo::create()->obtenerPeriodoActivo();
    }


    public function obtenerAreas()
    {
        return Area::create()->obtenerActivos();
    }

    public function obtenerConfiguracionesObjetivoOrganzacional($id)
    {
        $respuesta = new stdClass();

        $respuesta->empresa = Empresa::create()->obtenerEmpresaActivos();
        $respuesta->estado = Objetivo::create()->obtenerEstadosActivo();
        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAnioXId($id);
        return $respuesta;
    }

    public function editarObjetivoOrganizacional($id)
    {
        $respuesta = new stdClass();

        //          $respuesta->empresa = Empresa::create()->obtenerEmpresaActivos();
        $respuesta->estado = Objetivo::create()->obtenerEstadosActivo();
        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAnioXId($id);
        return $respuesta;
    }

    public function editarObjetivoArea($id)
    {
        $respuesta = new stdClass();

        //          $respuesta->empresa = Empresa::create()->obtenerEmpresaActivos();
        $respuesta->estado = Objetivo::create()->obtenerEstadosActivo();
        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAreaXId($id);
        return $respuesta;
    }

    public function obtenerConfiguracionesObjetivoIndividual($id)
    {
        $respuesta = new stdClass();

        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAnioXId($id);
        return $respuesta;
    }

    public function obtenerObjetivoIndividualXId($id)
    {
        $respuesta = Objetivo::create()->obtenerObjetivoIndividualXId($id);
        return $respuesta;
    }

    public function obtenerObjetivoIndividualXIdXEstado($id)
    {
        $respuesta = Objetivo::create()->obtenerObjetivoIndividualXIdXEstado($id);
        return $respuesta;
    }

    public function obtenerIndicadorFinalXId($id)
    {
        $respuesta = Objetivo::create()->obtenerIndicadorFinalXId($id);
        return $respuesta;
    }

    public function obtenerIndicadorFinalXIdXAnio($id, $periodo_id)
    {
        $respuesta = Objetivo::create()->obtenerIndicadorFinalXIdXAnio($id, $periodo_id);
        return $respuesta;
    }
    public function obtenerIndicadorFinalXIdXArea($id)
    {
        $respuesta = Objetivo::create()->obtenerIndicadorFinalXIdXArea($id);
        return $respuesta;
    }

    public function obtenerConfiguracionesObjetivoArea($id)
    {
        $respuesta = new stdClass();

        //        $respuesta->empresa = Empresa::create()->obtenerEmpresaActivos();  
        $respuesta->area = Area::create()->obtenerActivos();
        $respuesta->estado = Objetivo::create()->obtenerEstadosActivo();
        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAreaXId($id);
        return $respuesta;
    }

    public function obtenerObjetivoAnioXPropietario($propietario)
    {
        $respuesta = new stdClass();

        $respuesta->objetivoAnio = Objetivo::create()->obtenerObjetivoAnioXPropietario($propietario);
        return $respuesta;
    }

    public function guardar($id, $usuarioId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $exito, $peso, $meta, $logro)
    {
        $respuesta = Objetivo::create()->guardar($id, $usuarioId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $exito, $peso, $meta, $logro);
        return $respuesta;
    }

    public function guardarObjetivoArea($id, $usuarioId, $areaId, $periodoId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $exito, $peso, $meta, $logro, $objetivoAnioId)
    {
        $respuesta = Objetivo::create()->guardarObjetivoArea($id, $usuarioId, $areaId, $periodoId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $exito, $peso, $meta, $logro, $objetivoAnioId);
        return $respuesta;
    }

    public function guardarObjetivoIndividual($id, $usuarioId, $colaboradorId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro, $peso, $meta, $exito)
    {
        $validacionPesoAcumulado = Objetivo::create()->agregarPesoAcumulado($colaboradorId, $periodoId, $id);
        if (!ObjectUtil::isEmpty($validacionPesoAcumulado[0]["acumulado"])) {
            $valorValidacion = $validacionPesoAcumulado[0]["acumulado"] * 1;
            $valorTotalPeso = $valorValidacion + ($peso * 1);
            if ($valorTotalPeso > 100) {
                throw new WarningException('Ya superó el peso de los objetivos,intente con otro colaborador');
            }
        } else {
            if (($peso * 1) > 100) {
                throw new WarningException('Ya superó el peso de los objetivos,intente con otro colaborador');
            }
        }
        $respuesta = Objetivo::create()->guardarObjetivoIndividual($id, $usuarioId, $colaboradorId, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro, $peso, $meta, $exito);
        return $respuesta;
    }

    public function obtenerObjetivosXCriterios($periodo, $colaborador, $usuario_id)
    {
        $respuesta = Objetivo::create()->obtenerObjetivosXCriterios($periodo, $colaborador, $usuario_id);
        return $respuesta;
    }

    public function eliminarObjetivo($id, $tipo)
    {
        $respuesta = Objetivo::create()->eliminarObjetivo($id, $tipo);
        return $respuesta;
    }

    public function eliminarObjetivoIndividual($id)
    {
        $respuesta = Objetivo::create()->eliminarObjetivoIndividual($id);
        return $respuesta;
    }

    public function obtenerObjetivosXEstado()
    {
        return Objetivo::create()->obtenerObjetivosXEstado();
    }

    public function agregarPesoAcumulado($colaboradorId, $periodo)
    {
        $respuesta = Objetivo::create()->agregarPesoAcumulado($colaboradorId, $periodo, null);
        return $respuesta;
    }

    public function agregarPesoAcumuladoPorAnio($colaboradorId, $periodo)
    {
        $respuesta = Objetivo::create()->agregarPesoAcumuladoPorAnio($colaboradorId, $periodo);
        return $respuesta;
    }

    public function agregarPesoAcumuladoPorArea($colaboradorId, $periodo)
    {
        $respuesta = Objetivo::create()->agregarPesoAcumuladoPorArea($colaboradorId, $periodo);
        return $respuesta;
    }

    public function guardarEvaluacionObjetivo($id, $usuarioId, $cargoId, $periodoId, $nombreUsuario, $cargoDesc)
    {
        // Los objetivos solo se registran si forman parte del desempeño del periodo (Configuración por período)
        if (ObjectUtil::isEmpty($id) && ResultadoEvaluacionNegocio::create()->pesoComponente($periodoId, 'OBJETIVOS') <= 0) {
            throw new WarningException('El período no evalúa objetivos: su desempeño es '
                . ResultadoEvaluacionNegocio::create()->describirEje($periodoId, 'X') . '.');
        }

        $respuesta = Objetivo::create()->guardarEvaluacionObjetivo($id, $usuarioId, $cargoId, $periodoId, $nombreUsuario, $cargoDesc);
        return $respuesta;
    }

    public function guardarEvaluacionObjetivoEstado($id, $estado, $usuarioId)
    {

        $respuesta = Objetivo::create()->guardarEvaluacionObjetivoEstado($id, $estado, $usuarioId);
        return $respuesta;
    }

    public function obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo)
    {
        $respuesta = Objetivo::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);
        return $respuesta;
    }

    public function obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo)
    {
        $detalles = Objetivo::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);

        foreach ($detalles as &$detalle) {
            $detalle['comentarios'] = Objetivo::create()->obtenerComentariosDetalle($detalle['id']);


            // Iterar sobre cada comentario para agregar las evidencias
            foreach ($detalle['comentarios'] as &$comentario) {
                $comentario['evidencias'] = Objetivo::create()->obtenerEvidenciasPorIdComentario($comentario['id']);
            }
        }


        return $detalles;
    }

    public function obtenerEvaluacionObjetivosXCriterios($periodo,  $usuarioIds)
    {
        $respuesta = Objetivo::create()->obtenerEvaluacionObjetivosXCriterios($periodo, $usuarioIds);
        return $respuesta;
    }
    public function obtenerEvaluacionObjetivosXCriteriosEstado2($periodo,  $usuarioIds)
    {
        $respuesta = Objetivo::create()->obtenerEvaluacionObjetivosXCriteriosEstado2($periodo, $usuarioIds);
        return $respuesta;
    }

    public function guardarEvaluacionObjetivoIndividualDetalle($id, $txtObjetivo, $txtPeso, $txtIndicador, $txtIndicadorFormula, $txtMeta, $txtFechaVencimiento, $usuarioId, $cbo_progreso, $id_evaluacion_objetivo_detalle, $orden, $txtPuntaje, $txtMetaLograda, $txtComentarioRevision)
    {
        $respuesta = Objetivo::create()->guardarEvaluacionObjetivoIndividualDetalle($id, $txtObjetivo, $txtPeso, $txtIndicador, $txtIndicadorFormula, $txtMeta, $txtFechaVencimiento, $usuarioId, $cbo_progreso, $id_evaluacion_objetivo_detalle, $orden, $txtPuntaje, $txtMetaLograda, $txtComentarioRevision);
        return $respuesta;
    }

    public function guardarEvaluacionObjetivoDetalleEstado($id, $estado, $usuarioId)
    {

        $respuesta = Objetivo::create()->guardarEvaluacionObjetivoDetalleEstado($id, $estado, $usuarioId);
        return $respuesta;
    }


    public function obtenerDetalleEvaluacionDetalleXid($idEvaluacionObjetivoDetalle)
    {
        $respuesta = Objetivo::create()->obtenerDetalleEvaluacionDetalleXid($idEvaluacionObjetivoDetalle);
        return $respuesta;
    }
    public function eliminarEvaluacionObjetivoIndividual($id)
    {
        $respuesta = Objetivo::create()->eliminarEvaluacionObjetivoIndividual($id);
        return $respuesta;
    }

    public function actualizarOrdenObjetivoDetalle($id, $orden)
    {

        $respuesta = Objetivo::create()->actualizarOrdenObjetivoDetalle($id, $orden);
        return $respuesta;
    }
    public function eliminarEvaluacionObjetivoIndividualDetalle($id)
    {
        $respuesta = Objetivo::create()->eliminarEvaluacionObjetivoIndividualDetalle($id);
        return $respuesta;
    }


    public function notificarAJefe($dataObjCabecera)
    {

        $dataObjCabecera;

        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }

        // obtengo la descripcion del periodo y nombre del colaborador para el correo

        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];

        // obtener el id de la persona de la evaluacion
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener el jefe a cargo de la persona de la evaluacion
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = $dataJefe['0']['email_jefeGerente'];
        $usuario = $dataJefe['0']['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe['0']['nombre_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACION DE OBJETIVOS - ' . $descripcionPersona . ' - ' . $descripcionPeriodo . ' - PENDIENTE DE JEFE DIRECTO';
        $cc = null;
        $to = $correosDestinatarios;
        //  $to = 'kvalderrama@imaginatecperu.com';
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
                        <head>
                            <style>
                                body {
                                    background-color: #eee;
                                    background-image: none;
                                    background-repeat: repeat;
                                    color: #333;
                                    font-family: Helvetica, Arial, sans-serif;
                                    line-height: 1.25;
                                }
                            </style>
                        </head>
                        <body>
                            <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                                <tbody>
                                    <tr>
                                        <td align='center' valign='top'>
                                            <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                                <tbody>
                                                    <tr>
                                                        <td align='center' valign='top'>
                                                            <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                                <tbody>
                                                                    <tr>
                                                                        <td align='center' valign='top'>
                                                                            <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                                <tbody>
                                                                                    <tr>
                                                                                        <td align='center' valign='middle' style='padding: 10;'>
                                                                                            <img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'>
                                                                                            </a>
                                                                                        </td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                            <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                                <tbody>
                                                                                    <tr>
                                                                                        <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                            <p>&nbsp;</p>
                                                                                        </td>
                                                                                        <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                            <p>&nbsp;</p>
                                                                                        </td>
                                                                                        <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                            <p>&nbsp;</p>
                                                                                        </td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td align='center' valign='top'>
                                                                            <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                                <tbody>
                                                                                    <tr>
                                                                                        <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'>PLAN DE EVALUACIÓN DE OBJETIVOS DE {$descripcionPersona}  {$descripcionPeriodo} – PENDIENTE DE JEFE DIRECTO</td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </td>

                                                                        
                                                                    </tr>
                                                                    <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                        <tr>
                                                                            <td style='text-align: justify;font-size:14px;'>
                                                                                <b>Estimado(a) usuario(a) {$nombreJefe}</b><br><br>
                                                                                <p>El colaborador {$descripcionPersona} ha registrado correctamente sus objetivos del periodo {$descripcionPeriodo},los cuales se encuentran pendientes de su aprobación.</p>
                                                                                <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y aprobación correspondiente.</p>
                                                                                <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                                <p>Saludos cordiales.</p>
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                    <tr>
                                                                        <td align='center' valign='top'>
                                                                            <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                                <tbody>
                                                                                    <tr>
                                                                                        <td align='center' valign='middle'>
                                                                                            <div>
                                                                                                <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                                <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                            </div>
                                                                                        </td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </body>
                        </html>
                        
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $log = "Enviar notificación a jefe";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }

    public function actualizarEstado2EvaluacionObjetivo($id, $usuarioId)
    {
        $respuesta = Objetivo::create()->actualizarEstado2EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }
    public function actualizarEstado3EvaluacionObjetivo($id, $usuarioIdModificador, $motivo)
    {
        $respuesta = Objetivo::create()->actualizarEstado3EvaluacionObjetivo($id, $usuarioIdModificador, $motivo);
        return $respuesta;
    }



    public function actualizarEstado5EvaluacionObjetivo($id, $usuarioId)
    {
        $respuesta = Objetivo::create()->actualizarEstado5EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }
    public function actualizarEstado6EvaluacionObjetivo($id, $usuarioId)
    {
        $respuesta = Objetivo::create()->actualizarEstado6EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }
    public function actualizarEstado7EvaluacionObjetivo($id, $usuarioId)
    {
        $respuesta = Objetivo::create()->actualizarEstado7EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }
    public function actualizarEstado8EvaluacionObjetivo($id, $usuarioId)
    {
        $respuesta = Objetivo::create()->actualizarEstado8EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }




    public function notificarEmailRechazoAColaborador($dataObjCabecera, $motivo, $usuarioIdModificador)
    {

        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }

        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $dataUsuariomodificador = Objetivo::create()->obtenerXIdusuarioInformacionCargo((int)$usuarioIdModificador);
        $nombreModificador = $dataUsuariomodificador[0]['empleado_nombre'];
        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = $dataColaborador['0']['correo_electronico'];
        $usuario = $dataJefe[0]['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS ' . $descripcionPersona . ' ' . $descripcionPeriodo . ' - RECHAZADA';
        $cc = null;
        $to = $correosDestinatarios;
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\"  title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS -  {$descripcionPersona} {$descripcionPeriodo}  - RECHAZADA</td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        <b>Estimado(a) usuario(a) {$descripcionPersona}</b><br><br>
                                                                        <p>Le informamos que sus objetivos del periodo {$descripcionPeriodo} han sido <span style='color: red;'>rechazados</span> por {$nombreModificador} por el siguiente motivo:</p>
                                                                        <b>  {$motivo}  </b><br><br>
                                                                        <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y actualización correspondiente.</p>
                                                                        <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                        <p>Saludos cordiales.</p>
                                                                        
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }

    public function notificarEmailAprobaciionARRHH($dataObjCabecera)
    {

        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }


        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $nombreColaborador = $dataColaborador[0]["empleado_nombre"];

        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = EmailEnvioRrhh::create()->obtenerCorreosElectronicosRrhh();
        $usuario = $dataJefe[0]['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS - ' . $nombreColaborador . ' - ' . $descripcionPeriodo . ' PENDIENTE DE TH';
        $cc = null;
        $to = $correosDestinatarios[0]["correos_rrhh"];
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN OBJETIVO -  {$nombreColaborador}  -  {$descripcionPeriodo} PENDIENTE DE TH</td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        <b>Estimados(as) usuarios(as) de Talento Humano</b><br><br>
                                                                        <p>Reciban un cordial saludo.</p>
                                                                        Le informamos que los objetivos registrados por {$nombreColaborador} han sido revisados y aprobados por {$nombreJefe}, ahora se encuentran pendientes de aprobación por parte del área de Talento Humano. 
                                                                        <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y aprobación final correspondiente. </p>
                                                                        <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                        <p>Saludos cordiales. </p>
                                                                        
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }
    public function obtenerEvaluacionObjetivosXCriteriosEstado5($periodo, $area, $usuarioIds)
    {
        $respuesta = Objetivo::create()->obtenerEvaluacionObjetivosXCriteriosEstado5($periodo, $area, $usuarioIds);
        return $respuesta;
    }


    public function notificarEmailRechazoAColaboradorporRRHH($dataObjCabecera, $motivo, $usuario)
    {
        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }

        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $dataUsuariomodificador = Objetivo::create()->obtenerXIdusuarioInformacionCargo((int)$usuario);
        $nombreModificador = $dataUsuariomodificador[0]['empleado_nombre'];

        $correosDestinatarios = $dataColaborador['0']['correo_electronico'];

        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);

        $ccCorreoJefe = $dataJefe[0]['email_jefeGerente'];
        // $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS - ' . $descripcionPersona . ' ' . $descripcionPeriodo . ' – RECHAZADA';
        $cc = $ccCorreoJefe;
        $to = $correosDestinatarios;
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'>PLAN DE EVALUACIÓN OBJETIVOS  {$descripcionPersona}  {$descripcionPeriodo} – RECHAZADA </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        <b>Estimado {$descripcionPersona} </b><br><br>
                                                                        <p>Reciba un cordial saludo. </p>
                                                                        <p>Le informamos que sus objetivos del periodo {$descripcionPeriodo} han sido <span style='color: red;'>rechazados</span> por {$nombreModificador}, por el siguiente motivo: </p>
                                                                        <b>{$motivo} </b>
                                                                        <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y actualización correspondiente.</p>
                                                                        <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                        <p>Saludos cordiales.</p>
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }



    public function notificarEmailAprobacionAColaboradorPorRRHH($dataObjCabecera)
    {

        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }

        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $nombreColaborador = $dataColaborador[0]["empleado_nombre"];

        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = $dataColaborador['0']['correo_electronico'];
        $usuario = $dataJefe[0]['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];
        $ccCorreoJefe = $dataJefe[0]['email_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS ' . $nombreColaborador . ' - ' . $descripcionPeriodo . ' – EN EJECUCIÓN';
        $cc = $ccCorreoJefe;
        $to = $correosDestinatarios;
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS {$nombreColaborador}   {$descripcionPeriodo} – EN EJECUCIÓN</td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        <b>Estimado {$nombreColaborador} </b><br><br>
                                                                        <p>Reciba un cordial saludo. </p>
                                                                        <p>Le informamos que sus objetivos del periodo {$descripcionPeriodo} han sido aprobados tanto por su jefe directo como por el área de Talento Humano, y ahora están en fase de ejecución.</p>
                                                                        <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la actualización de sus avances y el cumplimiento de cada objetivo.</p>
                                                                        <p>Saludos cordiales.</p>
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }

    public function actualizarEstadoEvaluacionObjetivoDetalle($idDetalle, $posicionTablero)
    {
        $respuesta = Objetivo::create()->actualizarEstadoEvaluacionObjetivoDetalle($idDetalle, $posicionTablero);
        return $respuesta;
    }

    public function actualizarEstado2EvaluacionObjetivo_detalle($id)
    {
        $respuesta = Objetivo::create()->actualizarEstado2EvaluacionObjetivo_detalle($id);
        return $respuesta;
    }


    public function guardarEvidencia($fileData, $idComentario, $usuarioId)
    {

        foreach ($fileData as $file) {
            $inputFile = $file['base64'];
            $fileName = $file['name'];

            // Verificar si la cadena base64 ya tiene el prefijo
            if (strpos($inputFile, ';base64,') === false) {
                // Si no tiene el prefijo, añadimos uno genérico
                $inputFile = 'data:application/octet-stream;base64,' . $inputFile;
            }

            list(, $base64Data) = explode(';base64,', $inputFile);

            // Decodificar los datos base64
            $fileData = base64_decode($base64Data);



            // Obtener la extensión original del archivo
            $extension = pathinfo($fileName, PATHINFO_EXTENSION);

            // Crear un nombre único para el archivo
            $newFileName = uniqid() . '.' . $extension;

            // Especificar la ruta donde se guardará el archivo
            $filePath = '../../vistas/com/Objetivos/documentos/' . $newFileName;

            // Guardar el archivo en el servidor
            if (file_put_contents($filePath, $fileData)) {
                $response = Objetivo::create()->guardarComentarioEvidencia($idComentario, $fileName, $newFileName, $usuarioId);
            } else {
                throw new WarningException('No se cargo correctamente su evidencia 22 ' . $fileName);
            }
        }
        return $response;
    }


    public function obtenerComentariosEvidencias($idEvaluacionObjetivoDetalle)
    {

        $detalles = [];

        // Obtén los comentarios como un array asociativo
        $detalles['comentarios'] = Objetivo::create()->obtenerComentariosDetalle((int)$idEvaluacionObjetivoDetalle);

        // Iterar sobre cada comentario para agregar las evidencias
        foreach ($detalles['comentarios'] as &$comentario) {
            // Asegúrate de que $comentario es un array
            $comentario['evidencias'] = Objetivo::create()->obtenerEvidenciasPorIdComentario((int)$comentario['id']);
        }

        return $detalles;
    }
    public function eliminarEvidenciaXId($id)
    {
        $respuesta = Objetivo::create()->eliminarEvidenciaXId($id);
        return $respuesta;
    }

    public function obtenerEmailVencidosObjetivos()
    {
        $email = new EmailEnvioUtil();
        $obtenerEmailPendientes = Objetivo::create()->obtenerEmailObjetivosVencidos();
        if ($obtenerEmailPendientes != null) {
            foreach ($obtenerEmailPendientes as $index => $item) {

                $empresa_id = $item['empresa_id'];

                if ($empresa_id == 1000) {
                    $empresa = 'logoOlympic.png';
                } else if ($empresa_id == 1100) {
                    $empresa = 'logoZeus.png';
                } else if ($empresa_id = 1200) {
                    $empresa = 'SDEPiura.png';
                } else if ($empresa_id = 1400) {
                    $empresa = 'SouthAmerican.png';
                }

                $colaborador = $item['nombres_usuario'];
                $descripcionObjetivo = $item['objetivo_descripcion'];
                $periodoDescripcion = $item['periodo_desc'];
                $to = $item['destinatario'];
                $cc = null;
                $bcc = null;
                $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS - ' . $colaborador . ' ' . $periodoDescripcion . ' - ' .  $item['asunto'];
                $asuntoCorreo =  $item['asunto'];
                $cuerpo  = "<html>
                <head>
                    <style>
                        body {
                            background-color: #eee;
                            background-image: none;
                            background-repeat: repeat;
                            color: #333;
                            font-family: Helvetica, Arial, sans-serif;
                            line-height: 1.25;
                        }
                    </style>
                </head>
                <body>
                    <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                        <tbody>
                            <tr>
                                <td align='center' valign='top'>
                                    <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                        <tbody>
                                            <tr>
                                                <td align='center' valign='top'>
                                                    <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                        <tbody>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle' style='padding: 10;'>
                                                                                    <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                    <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                                <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                                <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS - {$colaborador} {$periodoDescripcion} - {$asuntoCorreo}</td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tr>
                                                                        <td style='text-align: justify;font-size:14px;'>
                                                                            <b>Estimado usuario  {$colaborador} </b><br><br>
                                                                            <p>Reciba un cordial saludo.</p>
                                                                            <p>Le informamos que el objetivo  '{$descripcionObjetivo}'  ha vencido hace 1 día. </p>
                                                                            <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y actualización correspondiente</p>
                                                                            <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                            <p>Saludos cordiales.</p>
                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle'>
                                                                                    <div>
                                                                                        <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                        <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                    </div>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </body>
                </html>
                ";
                $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);

                if ($enviarCorreo['status'] == '0') {
                    $contenido = "No se envió el correo por alguna falla en el servidor.";

                    echo $enviarCorreo['mensaje'] . "<br>";
                } else {
                    $contenido = "Correo enviado satisfactoriamente. ";

                    echo $contenido;
                }
            }
        }
        return $enviarCorreo;
    }


    public function obtenerEmailObjetivosPorVencer15Dias()
    {
        $email = new EmailEnvioUtil();
        $obtenerEmailPendientes = Objetivo::create()->obtenerEmailObjetivosPorVencer15Dias();
        if ($obtenerEmailPendientes != null) {
            foreach ($obtenerEmailPendientes as $index => $item) {
                $empresa_id = $item['empresa_id'];

                if ($empresa_id == 1000) {
                    $empresa = 'logoOlympic.png';
                } else if ($empresa_id == 1100) {
                    $empresa = 'logoZeus.png';
                } else if ($empresa_id = 1200) {
                    $empresa = 'SDEPiura.png';
                } else if ($empresa_id = 1400) {
                    $empresa = 'SouthAmerican.png';
                }
                $colaborador = $item['nombres_usuario'];
                $descripcionObjetivo = $item['objetivo_descripcion'];
                $periodoDescripcion = $item['periodo_desc'];
                $fechaCumplimientoObjetivo = $item['fecha_cumplimiento'];
                $to = $item['destinatario'];
                $cc = null;
                $bcc = null;
                $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS - ' . $colaborador . ' ' . $periodoDescripcion . ' - ' .  $item['asunto'];
                $asuntoCorreo =  $item['asunto'];
                $cuerpo  = "<html>
                <head>
                    <style>
                        body {
                            background-color: #eee;
                            background-image: none;
                            background-repeat: repeat;
                            color: #333;
                            font-family: Helvetica, Arial, sans-serif;
                            line-height: 1.25;
                        }
                    </style>
                </head>
                <body>
                    <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                        <tbody>
                            <tr>
                                <td align='center' valign='top'>
                                    <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                        <tbody>
                                            <tr>
                                                <td align='center' valign='top'>
                                                    <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                        <tbody>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle' style='padding: 10;'>
                                                                                    <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                    <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                                <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                                <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                    <p>&nbsp;</p>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS - {$colaborador} {$periodoDescripcion} - {$asuntoCorreo}</td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tr>
                                                                        <td style='text-align: justify;font-size:14px;'>
                                                                            <b>Estimado(a) usuario(a)  {$colaborador} </b><br><br>
                                                                            <p>Reciba un cordial saludo.</p>
                                                                            <p>Le informamos que el objetivo  '{$descripcionObjetivo}' está por vencer dentro de 15 días calendarios el día {$fechaCumplimientoObjetivo} </p>
                                                                            <p>Le agradecemos ingresar al sistema Intranet, en el módulo 9BOX, para proceder con la revisión y actualización correspondiente.</p>
                                                                            <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                            <p>Saludos cordiales.</p>
                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                            </tr>
                                                            <tr>
                                                                <td align='center' valign='top'>
                                                                    <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                        <tbody>
                                                                            <tr>
                                                                                <td align='center' valign='middle'>
                                                                                    <div>
                                                                                        <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                        <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                    </div>
                                                                                </td>
                                                                            </tr>
                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </body>
                </html>
                ";
                $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);

                if ($enviarCorreo['status'] == '0') {
                    $contenido = "No se envió el correo por alguna falla en el servidor.";

                    echo $enviarCorreo['mensaje'] . "<br>";
                } else {
                    $contenido = "Correo enviado satisfactoriamente. ";

                    echo $contenido;
                }
            }
        }
        return $enviarCorreo;
    }


    public function notificarEmailColaboradorARRHH($dataObjCabecera)
    {

        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }


        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $nombreColaborador = $dataColaborador[0]["empleado_nombre"];

        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = $dataColaborador['0']['correo_electronico'];
        $usuario = $dataJefe[0]['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];
        $ccCorreoJefe = $dataJefe[0]['email_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS ' . $nombreColaborador . ' - ' . $descripcionPeriodo . ' – EN PENDIENTE DE EVALUACIÓN';
        $cc = $ccCorreoJefe;
        $to = $correosDestinatarios;
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS {$nombreColaborador}  {$descripcionPeriodo} – EN PENDIENTE DE EVALUACIÓN</td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        
                                                                        <b>Estimados(as) usuarios(as) de Talento Humano</b><br><br>
                                                                        <p>Reciban un cordial saludo.</p>
                                                                        Le informamos que {$nombreColaborador} ha completado su evaluación de objetivos correspondiente al período {$descripcionPeriodo} . La evaluación está ahora en espera de su revisión, donde se deberá registrar la meta lograda, el puntaje obtenido y los comentarios correspondientes.
                                                                        <p>Agradecemos que ingresen al sistema Intranet, en el módulo 9BOX, para proceder con la revisión anual correspondiente. </p>
                                                                        <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                        <p>Saludos cordiales. </p>
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
        return $respuesta;
    }




    public function notificarEmailEvaluacionFinalizadaPorRRHHAColaborador($dataObjCabecera)
    {

        // data de objetivocabecera 
        $dataObjCabecera;
        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }


        $descripcionPeriodo = $dataObjCabecera[0]['periodo'];
        $descripcionPersona = $dataObjCabecera[0]['nombre_apellido'];
        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener la data del colaborador de su objetivoCabecera!
        $dataColaborador = Objetivo::create()->obtenerXIdPersonaInformacionCargo($personaId);
        $nombreColaborador = $dataColaborador[0]["empleado_nombre"];

        // data jefe del colaborador de su objetivoCabecera!
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $correosDestinatarios = $dataColaborador['0']['correo_electronico'];
        $usuario = $dataJefe[0]['usuario_id_jefeGerente'];
        $nombreJefe = $dataJefe[0]['nombre_jefeGerente'];
        $ccCorreoJefe = $dataJefe[0]['email_jefeGerente'];

        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACIÓN DE OBJETIVOS ' . $nombreColaborador . ' - ' . $descripcionPeriodo . ' – FINALIZADA';
        $cc = $ccCorreoJefe;
        $to = $correosDestinatarios;
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo = "<html>
            <head>
                <style>
                    body {
                        background-color: #eee;
                        background-image: none;
                        background-repeat: repeat;
                        color: #333;
                        font-family: Helvetica, Arial, sans-serif;
                        line-height: 1.25;
                    }
                </style>
            </head>
            <body>
                <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                    <tbody>
                        <tr>
                            <td align='center' valign='top'>
                                <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                    <tbody>
                                        <tr>
                                            <td align='center' valign='top'>
                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                    <tbody>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='padding: 10;'>
                                                                                <a target='_blank'> <img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\"
                                                                                 title='LogoEmpresa' width='50%' height='50%'></a>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                <table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                            <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>
                                                                                <p>&nbsp;</p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'> EVALUACIÓN DE OBJETIVOS {$nombreColaborador}  {$descripcionPeriodo} – EVALUACIÓN FINALIZADA</td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <table style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;' cellspacing='0' cellpadding='0' border='0'>
                                                                <tr>
                                                                    <td style='text-align: justify;font-size:14px;'>
                                                                        
                                                                        <b>Estimado {$nombreColaborador}</b><br><br>
                                                                        <p>Reciban un cordial saludo.</p>
                                                                        Le informamos que la evaluación de objetivos correspondiente al período {$descripcionPeriodo} ha sido finalizada por el área de talento humano.
                                                                        <p>Agradecemos que ingresen al sistema Intranet, en el módulo 9BOX, para revisar su meta lograda, el puntaje obtenido y los comentarios ingresados por el área de talento humano </p>
                                                                        <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                        <p>Saludos cordiales. </p>
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </tr>
                                                        <tr>
                                                            <td align='center' valign='top'>
                                                                <table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align='center' valign='middle'>
                                                                                <div>
                                                                                    <small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado sólo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buzón de correo sin supervisión.</small>
                                                                                    <small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.' width='90px'></a></small>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </body>
            </html>
            ";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);

        return $respuesta;
    }

    private function estilosExcel()
    {


        $this->estiloInformacionDetalleLeft = array(
            'font' => array(
                'name' => 'Arial',
                'size' => 9
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => true
            )
        );

        $this->estiloInformacionDetalleCenter = array(
            'font' => array(
                'name' => 'Arial',
                'size' => 9
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => true
            )
        );
        $this->estiloInformacionDetalleCenterSinBorde = array(
            'font' => array(
                'name' => 'Arial',
                'size' => 9
            ),

            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => true
            )
        );

        $this->estiloInformacionCenterEnNegrita = array(
            'font' => array(
                'bold' => true,
                'name' => 'Arial',
                'size' => 9
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => true
            )
        );




        $this->estiloTituloEmpresa = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => 'C00000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            )
        );
        $this->estiloTituloCabecera = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            )
        );
        $this->estiloInformacion = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'size' => 10,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            )
        );
        $this->estiloBackgroundRosadoLetrasNegras = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 14,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => 'FCE4D6') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloBackgroundRojoLetrasBlancas = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 14,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => 'C00000') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloBackgroundAzulLetrasBlancas = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => '44546A') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloBackgroundAzulLetrasBlancasCentrado = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => '44546A') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloBackgroundVerdeLetrasBlancasCentrado = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => '339966') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloTituloConBorde = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 10,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloBackgroundAzulinoLetrasNegrasCentrado = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 9,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => 'F2F2F2') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
    }


    public function exportarExcelObjetivosPlanificados($id)
    {
        // $respuesta = $this->reportePorReporteCuenta($id);
        $respuesta = new stdClass();

        $idEvaluacionObjetivo = $id;

        $respuesta->evaluacionObjetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);

        $respuesta->evaluacion_objetivo_detalles = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);

        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            return $this->crearReporteExcelObjetivosPlanificados($respuesta);
        }
    }
    private function crearReporteExcelObjetivosPlanificados($respuesta)
    {
        $this->estilosExcel();

        $objPHPExcel = new PHPExcel();
        $dataObjCabecera = $respuesta->evaluacionObjetivo;

        $dataObjDetalles = $respuesta->evaluacion_objetivo_detalles;

        $i = 1;
        // Aplicar estilo sin bordes a toda la hoja
        $sheet = $objPHPExcel->getActiveSheet();
        //  $highestRow = $sheet->getHighestRow(); // Obtener el número de la fila más alta
        //  $highestColumn = $sheet->getHighestColumn(); // Obtener la columna más alta (en letra)

        $sheet->getStyle('A1:Z200')->applyFromArray(
            array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => array(
                            'rgb' => 'FFFFFF'
                        )
                    )
                )
            )
        );


        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', strtoupper($dataObjCabecera[0]['alias']))
            ->setCellValue('A2', 'EVALUACIÓN OBJETIVO')
            ->setCellValue('A3', 'Talento Humano');
        $objPHPExcel->getActiveSheet()->getStyle('A1')->applyFromArray($this->estiloTituloEmpresa);
        $objPHPExcel->getActiveSheet()->getStyle('A2')->applyFromArray($this->estiloTituloCabecera);
        $objPHPExcel->getActiveSheet()->getStyle('A3')->applyFromArray($this->estiloInformacion);


        $empresa_id = $dataObjCabecera[0]['empresa_id'];
        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }


        // Cargar la imagen
        $objDrawing = new PHPExcel_Worksheet_Drawing();
        $objDrawing->setName('Mi imagen');
        $objDrawing->setDescription('Descripción de la imagen');
        $objDrawing->setPath(__DIR__ . '/../../vistas/images/' . $empresa); // Ruta de la imagen
        $objDrawing->setHeight(300);
        $objDrawing->setWidth(200);

        // Colocar la imagen en la celda A1
        $objDrawing->setCoordinates('S1');
        $objDrawing->setWorksheet($objPHPExcel->getActiveSheet());

        $i += 1;
        $objPHPExcel->getActiveSheet()->mergeCells('A6:V6');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A6', 'EVALUACIÓN ANUAL OBJETIVOS');

        $objPHPExcel->getActiveSheet()->getStyle('A6:V6')->applyFromArray($this->estiloBackgroundRojoLetrasBlancas);




        $objPHPExcel->getActiveSheet()->mergeCells('A8:B8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A8', 'Nombres y apellidos');
        $objPHPExcel->getActiveSheet()->getStyle('A8:B8')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C8:E8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C8', $dataObjCabecera[0]['nombre_apellido']);
        $objPHPExcel->getActiveSheet()->getStyle('C8:E8')->applyFromArray($this->estiloTituloConBorde);


        $objPHPExcel->getActiveSheet()->mergeCells('F8:H8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F8', 'DNI');
        $objPHPExcel->getActiveSheet()->getStyle('F8:H8')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I8:L8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I8', $dataObjCabecera[0]['documento_numero']);
        $objPHPExcel->getActiveSheet()->getStyle('I8:L8')->applyFromArray($this->estiloTituloConBorde);




        $objPHPExcel->getActiveSheet()->mergeCells('A9:B9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A9', 'Cargo');
        $objPHPExcel->getActiveSheet()->getStyle('A9:B9')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C9:E9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C9', $dataObjCabecera[0]['cargo_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C9:E9')->applyFromArray($this->estiloTituloConBorde);


        // formatear fecha d/m/y
        $fechaIngreso = $dataObjCabecera[0]['fecha_ingreso'];
        $date = new DateTime($fechaIngreso);
        $fechaFormateada = $date->format('d/m/y');

        $objPHPExcel->getActiveSheet()->mergeCells('F9:H9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F9', 'Fecha ingreso');
        $objPHPExcel->getActiveSheet()->getStyle('F9:H9')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I9:L9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I9', $fechaFormateada);
        $objPHPExcel->getActiveSheet()->getStyle('I9:L9')->applyFromArray($this->estiloTituloConBorde);





        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener el jefe a cargo de la persona de la evaluacion
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);

        $objPHPExcel->getActiveSheet()->mergeCells('A10:B10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A10', 'Área');
        $objPHPExcel->getActiveSheet()->getStyle('A10:B10')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C10:E10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C10', $dataObjCabecera[0]['area_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C10:E10')->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('F10:H10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F10', 'Nombre del superior inmediato');
        $objPHPExcel->getActiveSheet()->getStyle('F10:H10')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I10:L10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I10',  $dataJefe[0]["nombre_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('I10:L10')->applyFromArray($this->estiloTituloConBorde);



        $objPHPExcel->getActiveSheet()->mergeCells('A11:B11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A11', 'Área');
        $objPHPExcel->getActiveSheet()->getStyle('A11:B11')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C11:E11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C11', $dataObjCabecera[0]['area_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C11:E11')->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('F11:H11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F11', 'Período de evaluación:');
        $objPHPExcel->getActiveSheet()->getStyle('F11:H11')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I11:L11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I11',  $dataObjCabecera[0]['periodo']);
        $objPHPExcel->getActiveSheet()->getStyle('I11:L11')->applyFromArray($this->estiloTituloConBorde);


        $objPHPExcel->setActiveSheetIndex()
            ->setCellValue('A14', 'Recuerda que:')
            ->setCellValue('A15', '1. La definición de los objetivos en lo más importante. Dichos objetivos deben estar alineados a los de tu área y a los de Olympic.')
            ->setCellValue('A16', '2. Si tienes problemas en definir el indicador, regresa siempre al objetivo, es muy probable que no lo puedas definir porque el objetivo no es claro.')
            ->setCellValue('A17', '3. La meta debe ser difícil pero alcanzable.')
            ->setCellValue('A18', '4. Los pesos deben sumar en total 100%.');
        $objPHPExcel->getActiveSheet()->getStyle('A14')->applyFromArray($this->estiloTituloCabecera);
        $objPHPExcel->getActiveSheet()->getStyle('A15')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A16')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A17')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A18')->applyFromArray($this->estiloInformacion);


        $objPHPExcel->getActiveSheet()->mergeCells('A20:V20');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A20', 'EVALUACIÓN OBJETIVO');

        $objPHPExcel->getActiveSheet()->getStyle('A20:V20')->applyFromArray($this->estiloBackgroundRosadoLetrasNegras);





        // ESTABLECER EL ALTO DE LAS FILAS

        $objPHPExcel->getActiveSheet()->getRowDimension(6)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(8)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(9)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(10)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(11)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(20)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(23)->setRowHeight(27); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(24)->setRowHeight(34); // Ajusta el valor de 40 según tus necesidades




        // ESTABLECER EL ANCHO DE LAS COLUMNAS
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(6.43); // Ancho de la columna A
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(26);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(18.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(16.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(17.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(11.43);

        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(15.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(20.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(23.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(17.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(20.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(20.14);


        $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(22.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setWidth(22.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(23.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setWidth(23.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setWidth(24.71);
        $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setWidth(24.71);



        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // DETALLES OBJETIVOS
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // $$$$ CABECERA IZQUIERDA
        $objPHPExcel->getActiveSheet()->mergeCells('A23:A24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A23', 'N°');
        $objPHPExcel->getActiveSheet()->getStyle('A23:A24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('B23:E24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B23', 'Objetivo');
        $objPHPExcel->getActiveSheet()->getStyle('B23:E24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('F23:F24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F23', 'Peso (%)');
        $objPHPExcel->getActiveSheet()->getStyle('F23:F24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('G23:H24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('G23', 'Indicador');
        $objPHPExcel->getActiveSheet()->getStyle('G23:H24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('I23:J24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I23', 'Fórmula del indicador');
        $objPHPExcel->getActiveSheet()->getStyle('I23:J24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('K23:L24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('K23', 'Meta esperada');
        $objPHPExcel->getActiveSheet()->getStyle('K23:L24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('M23:N24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('M23', 'Fecha de cumplimiento de meta	');
        $objPHPExcel->getActiveSheet()->getStyle('M23:N24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        // PRIMERA FILA 
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A25', '');
        $objPHPExcel->getActiveSheet()->getStyle('A25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);
        $objPHPExcel->getActiveSheet()->mergeCells('B25:N25');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B25', 'INDIVIDUALES');
        $objPHPExcel->getActiveSheet()->getStyle('B25:N25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);

        // // $$$$ CABECERA DERECHA

        // $objPHPExcel->getActiveSheet()->mergeCells('P23:V23');
        // $objPHPExcel->setActiveSheetIndex()->setCellValue('P23', 'Revisión Anual');
        // $objPHPExcel->getActiveSheet()->getStyle('P23:V23')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        // $objPHPExcel->setActiveSheetIndex()->setCellValue('P24', 'Meta lograda');
        // $objPHPExcel->getActiveSheet()->getStyle('P24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        // $objPHPExcel->getActiveSheet()->mergeCells('Q24:R24');
        // $objPHPExcel->setActiveSheetIndex()->setCellValue('Q24', 'Puntaje Obtenido (%)	');
        // $objPHPExcel->getActiveSheet()->getStyle('Q24:R24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        // $objPHPExcel->getActiveSheet()->mergeCells('S24:V24');
        // $objPHPExcel->setActiveSheetIndex()->setCellValue('S24', 'Comentarios de la revisión');
        // $objPHPExcel->getActiveSheet()->getStyle('S24:V24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        // $objPHPExcel->getActiveSheet()->mergeCells('P25:V25');
        // $objPHPExcel->setActiveSheetIndex()->setCellValue('P25', 'INDIVIDUALES');
        // $objPHPExcel->getActiveSheet()->getStyle('P25:V25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);



        $i += 24;

        $contador = 1;
        $pesoIncrementable = 0;


        foreach ($dataObjDetalles as $detalle) {

            // DETALLE IZQUIERDA 
            $objPHPExcel->setActiveSheetIndex()->setCellValue('A' . $i,  $contador);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, $detalle["descripcion"]);
            $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':E' . $i);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('F' . $i, $detalle['peso'] . ' %');
            $objPHPExcel->getActiveSheet()->mergeCells('F' . $i . ':F' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('G' . $i, ' ' . $detalle['indicador']);
            $objPHPExcel->getActiveSheet()->mergeCells('G' . $i . ':H' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('I' . $i, $detalle['indicador_formula']);
            $objPHPExcel->getActiveSheet()->mergeCells('I' . $i . ':J' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('K' . $i, ' ' . $detalle['meta_esperada'] . ' %');
            $objPHPExcel->getActiveSheet()->mergeCells('K' . $i . ':L' . $i);
            $fechaCumplimiento = $detalle['meta_fecha_cumplimiento'];
            $date = new DateTime($fechaCumplimiento);
            $fechaCumplimientoFormateada = $date->format('d/m/y');
            $objPHPExcel->setActiveSheetIndex()->setCellValue('M' . $i, $fechaCumplimientoFormateada);

            // // DETALLE DERECHA REVISION ANUAL
            // $objPHPExcel->setActiveSheetIndex()->setCellValue('P' . $i, $detalle["meta_lograda"] == '' ? '0 %' : ($detalle["meta_lograda"] . ' %'));

            // $objPHPExcel->getActiveSheet()->mergeCells('Q' . $i . ':R' . $i);
            // $objPHPExcel->setActiveSheetIndex()->setCellValue('Q' . $i, $detalle['meta_puntaje_obtenido'] == '' ? '0 %' : ($detalle['meta_puntaje_obtenido'] . ' %'));

            // $objPHPExcel->getActiveSheet()->mergeCells('S' . $i . ':V' . $i);
            // $objPHPExcel->setActiveSheetIndex()->setCellValue('S' . $i, $detalle['meta_comentario_revision']);



            $objPHPExcel->getActiveSheet()->mergeCells('M' . $i . ':N' . $i);
            // Aplica el estilo al rango de celdas
            $objPHPExcel->getActiveSheet()->getStyle('A' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
            $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':E' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);
            $objPHPExcel->getActiveSheet()->getStyle('F' . $i . ':N' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
            // $objPHPExcel->getActiveSheet()->getStyle('P' . $i . ':V' . $i)->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);
            $objPHPExcel->getActiveSheet()->getRowDimension($i)->setRowHeight(50);

            $i += 1;
            $contador++;
            $pesoIncrementable += $detalle['peso'];
        }


        // TOTAL DEL PESO DE LOS OBJETIVOS | IZQUIERDA
        $objPHPExcel->getActiveSheet()->mergeCells('A' . $i . ':E' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A' . $i, 'Total');
        $objPHPExcel->getActiveSheet()->getStyle('A' . $i . ':E' . $i)->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F' . $i, $pesoIncrementable . ' % ');
        $objPHPExcel->getActiveSheet()->getStyle('F' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
        $objPHPExcel->getActiveSheet()->getRowDimension($i)->setRowHeight(26.5);

        $i += 4;

        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // FIRMA COLABORADOR Y JEFE
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i + 4);
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i + 4)->applyFromArray($this->estiloInformacionDetalleCenter);

        // DERECHA 
        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i + 4);
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i + 4)->applyFromArray($this->estiloInformacionDetalleCenter);

        $i += 5;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Firma del colaborador/a');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionCenterEnNegrita);
        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Firma del superior inmediato');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionCenterEnNegrita);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Nombre completo: ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $dataObjCabecera[0]['nombre_apellido']);
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloTituloConBorde);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Nombre completo:');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, $dataJefe[0]["nombre_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloTituloConBorde);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Cargo ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $dataObjCabecera[0]['cargo_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Cargo:');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, $dataJefe[0]["cargo_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Fecha : ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, '');
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Fecha :');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, '');
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);




        $i += 2;



        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i + 3);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Habiendo conocido los objetivos individuales del cargo para el presente periodo, me comprometo a buscar la mejora continua de mi desempeño y habilidades para alcanzar los objetivos fijados líneas arriba.');

        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i + 3)->applyFromArray($this->estiloInformacionDetalleCenterSinBorde);

        // DERECHA 
        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i + 3);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Los objetivos han sido asignados de acuerdo a la posición que ocupa el colaborador y a las necesidades que Zeus debe atender con prioridad. Yo, como superior inmediato, me comprometo a darle seguimiento y apoyo en cada una de las consultas que el colaborador pueda tener.');

        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i + 3)->applyFromArray($this->estiloInformacionDetalleCenterSinBorde);








        $objPHPExcel->getActiveSheet()->setTitle("Objetivos");
        // Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
        $objPHPExcel->setActiveSheetIndex(0);
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        // Cambiar el nombre del archivo aquí
        $nombreArchivo = $dataObjCabecera[0]["usuario_nombre"] . '_objetivos_' . $dataObjCabecera[0]["periodo_desc"] . '.xlsx'; // Genera un nombre de archivo único basado en la fecha y hora actual

        // Guarda el archivo con el nuevo nombre
        $objWriter->save(__DIR__ . '/../../util/formatos/' . $nombreArchivo);

        return $nombreArchivo;
    }

    public function exportarExcelObjetivosRevisionAnual($id)
    {
        // $respuesta = $this->reportePorReporteCuenta($id);
        $respuesta = new stdClass();

        $idEvaluacionObjetivo = $id;

        $respuesta->evaluacionObjetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);

        $respuesta->evaluacion_objetivo_detalles = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);

        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            return $this->crearReporteExcelObjetivosRevisionAnual($respuesta);
        }
    }

    private function crearReporteExcelObjetivosRevisionAnual($respuesta)
    {
        $this->estilosExcel();

        $objPHPExcel = new PHPExcel();
        $dataObjCabecera = $respuesta->evaluacionObjetivo;

        $dataObjDetalles = $respuesta->evaluacion_objetivo_detalles;

        $i = 1;
        // Aplicar estilo sin bordes a toda la hoja
        $sheet = $objPHPExcel->getActiveSheet();
        //  $highestRow = $sheet->getHighestRow(); // Obtener el número de la fila más alta
        //  $highestColumn = $sheet->getHighestColumn(); // Obtener la columna más alta (en letra)

        $sheet->getStyle('A1:Z200')->applyFromArray(
            array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => array(
                            'rgb' => 'FFFFFF'
                        )
                    )
                )
            )
        );


        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', strtoupper($dataObjCabecera[0]['alias']))
            ->setCellValue('A2', 'EVALUACIÓN OBJETIVO')
            ->setCellValue('A3', 'Talento Humano');
        $objPHPExcel->getActiveSheet()->getStyle('A1')->applyFromArray($this->estiloTituloEmpresa);
        $objPHPExcel->getActiveSheet()->getStyle('A2')->applyFromArray($this->estiloTituloCabecera);
        $objPHPExcel->getActiveSheet()->getStyle('A3')->applyFromArray($this->estiloInformacion);

        $empresa_id = $dataObjCabecera[0]['empresa_id'];
        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }


        // Cargar la imagen
        $objDrawing = new PHPExcel_Worksheet_Drawing();
        $objDrawing->setName('Mi imagen');
        $objDrawing->setDescription('Descripción de la imagen');
        $objDrawing->setPath(__DIR__ . '/../../vistas/images/' . $empresa); // Ruta de la imagen
        $objDrawing->setHeight(300);
        $objDrawing->setWidth(200);

        // Colocar la imagen en la celda A1
        $objDrawing->setCoordinates('S1');
        $objDrawing->setWorksheet($objPHPExcel->getActiveSheet());

        $i += 1;
        $objPHPExcel->getActiveSheet()->mergeCells('A6:V6');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A6', 'EVALUACIÓN ANUAL OBJETIVOS');

        $objPHPExcel->getActiveSheet()->getStyle('A6:V6')->applyFromArray($this->estiloBackgroundRojoLetrasBlancas);




        $objPHPExcel->getActiveSheet()->mergeCells('A8:B8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A8', 'Nombres y apellidos');
        $objPHPExcel->getActiveSheet()->getStyle('A8:B8')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C8:E8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C8', $dataObjCabecera[0]['nombre_apellido']);
        $objPHPExcel->getActiveSheet()->getStyle('C8:E8')->applyFromArray($this->estiloTituloConBorde);


        $objPHPExcel->getActiveSheet()->mergeCells('F8:H8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F8', 'DNI');
        $objPHPExcel->getActiveSheet()->getStyle('F8:H8')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I8:L8');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I8', $dataObjCabecera[0]['documento_numero']);
        $objPHPExcel->getActiveSheet()->getStyle('I8:L8')->applyFromArray($this->estiloTituloConBorde);




        $objPHPExcel->getActiveSheet()->mergeCells('A9:B9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A9', 'Cargo');
        $objPHPExcel->getActiveSheet()->getStyle('A9:B9')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C9:E9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C9', $dataObjCabecera[0]['cargo_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C9:E9')->applyFromArray($this->estiloTituloConBorde);


        // formatear fecha d/m/y
        $fechaIngreso = $dataObjCabecera[0]['fecha_ingreso'];
        $date = new DateTime($fechaIngreso);
        $fechaFormateada = $date->format('d/m/y');

        $objPHPExcel->getActiveSheet()->mergeCells('F9:H9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F9', 'Fecha ingreso');
        $objPHPExcel->getActiveSheet()->getStyle('F9:H9')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I9:L9');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I9', $fechaFormateada);
        $objPHPExcel->getActiveSheet()->getStyle('I9:L9')->applyFromArray($this->estiloTituloConBorde);





        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        // obtener el jefe a cargo de la persona de la evaluacion
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);

        $objPHPExcel->getActiveSheet()->mergeCells('A10:B10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A10', 'Área');
        $objPHPExcel->getActiveSheet()->getStyle('A10:B10')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C10:E10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C10', $dataObjCabecera[0]['area_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C10:E10')->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('F10:H10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F10', 'Nombre del superior inmediato');
        $objPHPExcel->getActiveSheet()->getStyle('F10:H10')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I10:L10');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I10',  $dataJefe[0]["nombre_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('I10:L10')->applyFromArray($this->estiloTituloConBorde);



        $objPHPExcel->getActiveSheet()->mergeCells('A11:B11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A11', 'Área');
        $objPHPExcel->getActiveSheet()->getStyle('A11:B11')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('C11:E11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C11', $dataObjCabecera[0]['area_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('C11:E11')->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('F11:H11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F11', 'Período de evaluación:');
        $objPHPExcel->getActiveSheet()->getStyle('F11:H11')->applyFromArray($this->estiloBackgroundAzulLetrasBlancas);

        $objPHPExcel->getActiveSheet()->mergeCells('I11:L11');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I11',  $dataObjCabecera[0]['periodo']);
        $objPHPExcel->getActiveSheet()->getStyle('I11:L11')->applyFromArray($this->estiloTituloConBorde);


        $objPHPExcel->setActiveSheetIndex()
            ->setCellValue('A14', 'Recuerda que:')
            ->setCellValue('A15', '1. La definición de los objetivos en lo más importante. Dichos objetivos deben estar alineados a los de tu área y a los de Olympic.')
            ->setCellValue('A16', '2. Si tienes problemas en definir el indicador, regresa siempre al objetivo, es muy probable que no lo puedas definir porque el objetivo no es claro.')
            ->setCellValue('A17', '3. La meta debe ser difícil pero alcanzable.')
            ->setCellValue('A18', '4. Los pesos deben sumar en total 100%.');
        $objPHPExcel->getActiveSheet()->getStyle('A14')->applyFromArray($this->estiloTituloCabecera);
        $objPHPExcel->getActiveSheet()->getStyle('A15')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A16')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A17')->applyFromArray($this->estiloInformacion);
        $objPHPExcel->getActiveSheet()->getStyle('A18')->applyFromArray($this->estiloInformacion);


        $objPHPExcel->getActiveSheet()->mergeCells('A20:V20');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A20', 'EVALUACIÓN OBJETIVO');

        $objPHPExcel->getActiveSheet()->getStyle('A20:V20')->applyFromArray($this->estiloBackgroundRosadoLetrasNegras);





        // ESTABLECER EL ALTO DE LAS FILAS

        $objPHPExcel->getActiveSheet()->getRowDimension(6)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(8)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(9)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(10)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(11)->setRowHeight(29); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(20)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(23)->setRowHeight(27); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(24)->setRowHeight(34); // Ajusta el valor de 40 según tus necesidades




        // ESTABLECER EL ANCHO DE LAS COLUMNAS
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(6.43); // Ancho de la columna A
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(26);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(18.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(16.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(17.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(11.43);

        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(15.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(20.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(23.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(17.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(20.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(20.14);


        $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(22.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setWidth(22.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(23.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setWidth(23.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setWidth(24.71);
        $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setWidth(24.71);



        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // DETALLES OBJETIVOS
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // $$$$ CABECERA IZQUIERDA
        $objPHPExcel->getActiveSheet()->mergeCells('A23:A24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A23', 'N°');
        $objPHPExcel->getActiveSheet()->getStyle('A23:A24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('B23:E24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B23', 'Objetivo');
        $objPHPExcel->getActiveSheet()->getStyle('B23:E24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('F23:F24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F23', 'Peso (%)');
        $objPHPExcel->getActiveSheet()->getStyle('F23:F24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('G23:H24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('G23', 'Indicador');
        $objPHPExcel->getActiveSheet()->getStyle('G23:H24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('I23:J24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I23', 'Fórmula del indicador');
        $objPHPExcel->getActiveSheet()->getStyle('I23:J24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('K23:L24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('K23', 'Meta esperada');
        $objPHPExcel->getActiveSheet()->getStyle('K23:L24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('M23:N24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('M23', 'Fecha de cumplimiento de meta	');
        $objPHPExcel->getActiveSheet()->getStyle('M23:N24')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        // PRIMERA FILA 
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A25', '');
        $objPHPExcel->getActiveSheet()->getStyle('A25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);
        $objPHPExcel->getActiveSheet()->mergeCells('B25:N25');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B25', 'INDIVIDUALES');
        $objPHPExcel->getActiveSheet()->getStyle('B25:N25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);

        // $$$$ CABECERA DERECHA

        $objPHPExcel->getActiveSheet()->mergeCells('P23:V23');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('P23', 'Revisión Anual');
        $objPHPExcel->getActiveSheet()->getStyle('P23:V23')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        $objPHPExcel->setActiveSheetIndex()->setCellValue('P24', 'Meta lograda');
        $objPHPExcel->getActiveSheet()->getStyle('P24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('Q24:R24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('Q24', 'Puntaje Obtenido (%)	');
        $objPHPExcel->getActiveSheet()->getStyle('Q24:R24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('S24:V24');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('S24', 'Comentarios de la revisión');
        $objPHPExcel->getActiveSheet()->getStyle('S24:V24')->applyFromArray($this->estiloBackgroundVerdeLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('P25:V25');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('P25', 'INDIVIDUALES');
        $objPHPExcel->getActiveSheet()->getStyle('P25:V25')->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);



        $i += 24;

        $contador = 1;
        $pesoIncrementable = 0;


        foreach ($dataObjDetalles as $detalle) {

            // DETALLE IZQUIERDA 
            $objPHPExcel->setActiveSheetIndex()->setCellValue('A' . $i,  $contador);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, $detalle["descripcion"]);
            $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':E' . $i);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('F' . $i, $detalle['peso'] . ' %');
            $objPHPExcel->getActiveSheet()->mergeCells('F' . $i . ':F' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('G' . $i, ' ' . $detalle['indicador']);
            $objPHPExcel->getActiveSheet()->mergeCells('G' . $i . ':H' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('I' . $i, $detalle['indicador_formula']);
            $objPHPExcel->getActiveSheet()->mergeCells('I' . $i . ':J' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('K' . $i, ' ' . $detalle['meta_esperada'] . ' %');
            $objPHPExcel->getActiveSheet()->mergeCells('K' . $i . ':L' . $i);
            $fechaCumplimiento = $detalle['meta_fecha_cumplimiento'];
            $date = new DateTime($fechaCumplimiento);
            $fechaCumplimientoFormateada = $date->format('d/m/y');
            $objPHPExcel->setActiveSheetIndex()->setCellValue('M' . $i, $fechaCumplimientoFormateada);

            // DETALLE DERECHA REVISION ANUAL
            $objPHPExcel->setActiveSheetIndex()->setCellValue('P' . $i, $detalle["meta_lograda"] == '' ? '0 %' : ($detalle["meta_lograda"] . ' %'));

            $objPHPExcel->getActiveSheet()->mergeCells('Q' . $i . ':R' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('Q' . $i, $detalle['meta_puntaje_obtenido'] == '' ? '0 %' : ($detalle['meta_puntaje_obtenido'] . ' %'));

            $objPHPExcel->getActiveSheet()->mergeCells('S' . $i . ':V' . $i);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('S' . $i, $detalle['meta_comentario_revision']);



            $objPHPExcel->getActiveSheet()->mergeCells('M' . $i . ':N' . $i);
            // Aplica el estilo al rango de celdas
            $objPHPExcel->getActiveSheet()->getStyle('A' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
            $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':E' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);
            $objPHPExcel->getActiveSheet()->getStyle('F' . $i . ':N' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
            $objPHPExcel->getActiveSheet()->getStyle('P' . $i . ':V' . $i)->applyFromArray($this->estiloBackgroundAzulinoLetrasNegrasCentrado);
            $objPHPExcel->getActiveSheet()->getRowDimension($i)->setRowHeight(50);

            $i += 1;
            $contador++;
            $pesoIncrementable += $detalle['peso'];
        }


        // TOTAL DEL PESO DE LOS OBJETIVOS | IZQUIERDA
        $objPHPExcel->getActiveSheet()->mergeCells('A' . $i . ':E' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('A' . $i, 'Total');
        $objPHPExcel->getActiveSheet()->getStyle('A' . $i . ':E' . $i)->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('F' . $i, $pesoIncrementable . ' % ');
        $objPHPExcel->getActiveSheet()->getStyle('F' . $i)->applyFromArray($this->estiloInformacionDetalleCenter);
        $objPHPExcel->getActiveSheet()->getRowDimension($i)->setRowHeight(26.5);

        $i += 4;

        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // FIRMA COLABORADOR Y JEFE
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i + 4);
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i + 4)->applyFromArray($this->estiloInformacionDetalleCenter);

        // DERECHA 
        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i + 4);
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i + 4)->applyFromArray($this->estiloInformacionDetalleCenter);

        $i += 5;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Firma del colaborador/a');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionCenterEnNegrita);
        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Firma del superior inmediato');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionCenterEnNegrita);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Nombre completo: ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $dataObjCabecera[0]['nombre_apellido']);
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloTituloConBorde);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Nombre completo:');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, $dataJefe[0]["nombre_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloTituloConBorde);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Cargo ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $dataObjCabecera[0]['cargo_descripcion']);
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Cargo:');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, $dataJefe[0]["cargo_jefeGerente"]);
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);

        $i += 1;

        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Fecha : ');
        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, '');
        $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);


        // DERECHA 

        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':K' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Fecha :');
        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

        $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, '');
        $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloInformacionDetalleLeft);




        $i += 2;



        // IZQUIERDA 
        $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':G' . $i + 3);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, 'Habiendo conocido los objetivos individuales del cargo para el presente periodo, me comprometo a buscar la mejora continua de mi desempeño y habilidades para alcanzar los objetivos fijados líneas arriba.');

        $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':G' . $i + 3)->applyFromArray($this->estiloInformacionDetalleCenterSinBorde);

        // DERECHA 
        $objPHPExcel->getActiveSheet()->mergeCells('J' . $i . ':P' . $i + 3);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, 'Los objetivos han sido asignados de acuerdo a la posición que ocupa el colaborador y a las necesidades que Zeus debe atender con prioridad. Yo, como superior inmediato, me comprometo a darle seguimiento y apoyo en cada una de las consultas que el colaborador pueda tener.');

        $objPHPExcel->getActiveSheet()->getStyle('J' . $i . ':P' . $i + 3)->applyFromArray($this->estiloInformacionDetalleCenterSinBorde);








        $objPHPExcel->getActiveSheet()->setTitle("Objetivos");
        // Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
        $objPHPExcel->setActiveSheetIndex(0);
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

        // Cambiar el nombre del archivo aquí
        $nombreArchivo = $dataObjCabecera[0]["usuario_nombre"] . '_objetivos_' . $dataObjCabecera[0]["periodo_desc"] . '.xlsx'; // Genera un nombre de archivo único basado en la fecha y hora actual

        // Guarda el archivo con el nuevo nombre
        $objWriter->save(__DIR__ . '/../../util/formatos/' . $nombreArchivo);


        return $nombreArchivo;
    }

    public function exportarPDFPlanificado($id)
    {
        $respuesta = new stdClass();
        $data = new stdClass();

        $idEvaluacionObjetivo = $id;

        $data->evaluacionObjetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);

        $data->evaluacion_objetivo_detalles = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);



        $hoy = date("Y_m_d_H_i_s");
        $pdf = 'EvaluacionObjetivo' . $hoy . '.pdf';


        $url = __DIR__ . '/../../vistas/com/Objetivos/documentosPDF/' . $pdf;




        if (ObjectUtil::isEmpty($data)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            $nombre = $this->generarDocumentoPDFPlanificado($url, $data, $pdf);
        }

        $respuesta->url = $url;
        $respuesta->nombre = $nombre;
        $respuesta->pdf = $pdf;
        return $respuesta;
    }

    private function generarDocumentoPDFPlanificado($url, $data, $pdfNombre)
    {
        $dataObjCabecera = $data->evaluacionObjetivo;

        $dataObjDetalles = $data->evaluacion_objetivo_detalles;

        $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetMargins('15', '15',  '15');

        // Configurar el documento PDF
        $pdf->SetCreator('Imagina Technologies S.A.C.');
        $pdf->SetAuthor('Imagina Technologies S.A.C.');
        $pdf->SetTitle('Evaluación Objetivo' . $dataObjCabecera[0]["nombre_apellido"]);

        // Configurar la fuente del encabezado
        $PDF_FONT_SIZE_MAIN = 9;
        $pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', $PDF_FONT_SIZE_MAIN));


        // Desactivar el encabezado
        $pdf->setPrintHeader(false); // Desactivar encabezado

        // Desactivar el pie de página
        $pdf->setPrintFooter(false); // Desactivar pie de página
        // Configurar los márgenes
        $pdf->SetHeaderMargin(0); // Eliminar el margen del encabezado
        $pdf->SetFooterMargin(0); // Eliminar el margen del pie de página

        // Establecer el auto breaking de las líneas
        $pdf->SetAutoPageBreak(TRUE, 10);

        // Configurar el factor de escala de imagen
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // Agregar una página
        $pdf->AddPage();



        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // ENCABEZADO
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // Establecer la fuente

        $xPosition = 15; // Posición X constante para todos los textos
        $yPosition = 10; // Posición Y inicial

        // Añadir el primer dato en negrita y color rojo
        $pdf->SetTextColor(255, 0, 0);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, strtoupper($dataObjCabecera[0]['alias']), 0, 1, 'L');

        // Restablecer el color del texto y la fuente a los valores predeterminados para el resto del contenido
        $pdf->SetTextColor(0, 0, 0); // Negro

        // Añadir el segundo dato debajo del primero
        $yPosition += 3; // Ajuste vertical para el segundo dato
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, 'EVALUACIÓN OBJETIVO', 0, 1, 'L');


        // Añadir el tercer dato debajo del segundo
        $yPosition += 3; // Ajuste vertical para el tercer dato
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, 'Talento Humano', 0, 1, 'L');

        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic_pdf.png';
        } else if ($empresa_id == 4) {
            $empresa = 'zeus-logo_pdf.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura_pdf.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican_pdf.png';
        }


        $rutaImagen = __DIR__ . '/../../vistas/images/' . $empresa;
        $pdf->Image($rutaImagen, 250, 2, 30, 0, '', '', 'T', false, 700, '', false, false, 0, false, false, false);



        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // RECTANGUNLO
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        // Ajustar la posición para el rectángulo
        $rectY = $yPosition + 7;
        $rectHeight = 6;
        $rectWidth = 270;

        // Dibujar el rectángulo de color rojo
        $pdf->SetFillColor(68, 84, 106); // Color de relleno rojo
        $pdf->Rect($xPosition, $rectY, $rectWidth, $rectHeight, 'F'); // Dibuja el rectángulo con relleno

        // Agregar el texto dentro del rectángulo
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 10);

        // Configurar la posición y dimensiones del texto
        $pdf->SetXY($xPosition, $rectY);
        $pdf->Cell($rectWidth, $rectHeight, 'EVALUACIÓN OBJETIVO', 0, 0, 'C'); // 'C' para centrar horizontalmente

        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CABECERA INFORMACION
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        $pdf->Ln(10);

        $alto = 5;
        $anchoContenido = 60;
        $ancho1 = 25;
        $ancho = 35;

        $pdf->SetFont('helvetica', 'B', 5);

        // Crear una celda con borde, texto centrado y relleno
        $pdf->SetFillColor(68, 84, 106);
        $pdf->Cell($ancho1, $alto, 'Nombres y apellidos	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['nombre_apellido'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno negro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'DNI		', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['documento_numero'], 1, 1, 'L');


        // formatear fecha d/m/y
        $fechaIngreso = $dataObjCabecera[0]['fecha_ingreso'];
        $date = new DateTime($fechaIngreso);
        $fechaFormateada = $date->format('d/m/y');

        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetFillColor(68, 84, 106); // Color de relleno negro
        $pdf->Cell($ancho1, $alto, 'Cargo', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['cargo_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Fecha ingreso		', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $fechaFormateada, 1, 1, 'L');


        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho1, $alto, 'Área	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['area_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Nombre del superior inmediato', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataJefe[0]["nombre_jefeGerente"], 1, 1, 'L');


        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho1, $alto, 'Área	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['area_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Período de evaluación:', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['periodo'], 1, 1, 'L');


        $pdf->Ln(2.5);


        $pdf->Cell(0, 2, 'Recuerda que:', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 6);
        $pdf->Cell(0, 2, '1. La definición de los objetivos en lo más importante. Dichos objetivos deben estar alineados a los de tu área y a los de Olympic.', 0, 1, 'L');
        $pdf->Cell(0, 2, '2. Si tienes problemas en definir el indicador, regresa siempre al objetivo, es muy probable que no lo puedas definir porque el objetivo no es claro.', 0, 1, 'L');
        $pdf->Cell(0, 2, '3. La meta debe ser difícil pero alcanzable.', 0, 1, 'L');
        $pdf->Cell(0, 2, '4. Los pesos deben sumar en total 100%.', 0, 1, 'L');
        $pdf->Ln(3);









        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CABECERA DETALLE OBJETIVOS PLANIFICADOS AZUL 
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        $altoCeldaDetalle = 8;
        $altoCeldaDetalleRevision = 4;
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell(5, $altoCeldaDetalle, 'N°', 1, 0, 'C', true);

        $pdf->Cell(44, $altoCeldaDetalle, 'Objetivo', 1, 0, 'C', true);

        $pdf->Cell(10, $altoCeldaDetalle, 'Peso %', 1, 0, 'C', true);

        $pdf->Cell(25, $altoCeldaDetalle, 'Indicador', 1, 0, 'C', true);
        $pdf->Cell(25, $altoCeldaDetalle, 'Formula del indicador', 1, 0, 'C', true);
        $pdf->Cell(20, $altoCeldaDetalle, 'Meta esperada', 1, 0, 'C', true);
        $pdf->Cell(35, $altoCeldaDetalle, 'Fecha de cumplimiento de meta', 1, 1, 'C', true);


        $pdf->SetFillColor(242, 242, 242); // Color de relleno azul claro
        $pdf->SetTextColor(0, 0, 0); // Color del texto blanco
        $pdf->Cell(164, 3.3, 'Individuales', 1, 1, 'C', true);









        $altoCeldaDetalle = 8;
        $contador = 1;
        $pesoIncrementable = 0;
        $contenedorAlto = 0;
        $limiteAltura = 70; // Límite de altura para agregar una nueva página
        $posYInicial = 87; // Posición y inicial, ajusta según sea necesario
        foreach ($dataObjDetalles as $detalle) {
            // Calcular la altura máxima necesaria para la fila
            $maxHeight = $altoCeldaDetalle; // Altura mínima de la celda

            $fechaCumplimiento = $detalle['meta_fecha_cumplimiento'];
            $date = new DateTime($fechaCumplimiento);
            $fechaCumplimientoFormateada = $date->format('d/m/y');

            // Calcular el alto necesario para cada columna
            $pdf->SetFont('helvetica', '', 6); // Asegúrate de usar la misma fuente y tamaño
            $h1 = $pdf->getStringHeight(5, $contador);
            $h2 = $pdf->getStringHeight(44, $detalle["descripcion"]);
            $h3 = $pdf->getStringHeight(10, $detalle["peso"] . ' %');
            $h4 = $pdf->getStringHeight(25, $detalle["indicador"]);
            $h5 = $pdf->getStringHeight(25, $detalle["indicador_formula"]);
            $h6 = $pdf->getStringHeight(20, $detalle["meta_esperada"] . ' %');
            $h7 = $pdf->getStringHeight(35, $fechaCumplimientoFormateada);

            $h8 = $pdf->getStringHeight(21, $detalle["meta_lograda"]);
            $h9 = $pdf->getStringHeight(30, $detalle['meta_puntaje_obtenido']);
            $h10 = $pdf->getStringHeight(40,  $detalle['meta_comentario_revision']);


            // Determinar el alto máximo de la fila
            $maxHeight = max($h1, $h2, $h3, $h4, $h5, $h6, $h7, $h8, $h9, $h10);

            // Verificar si se ha alcanzado el límite de altura
            if ($contenedorAlto + $maxHeight > $limiteAltura) {
                $pdf->AddPage(); // Agregar una nueva página
                $contenedorAlto = 0; // Reiniciar el contenedor de altura para la nueva página
                $posYInicial = $pdf->GetY(); // Reiniciar la posición y para la nueva página
            }



            // Dibujar cada celda con la altura calculada
            $pdf->MultiCell(5, $maxHeight, $contador, 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(44, $maxHeight, $detalle["descripcion"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(10, $maxHeight, $detalle["peso"] . ' %', 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(25, $maxHeight, $detalle["indicador"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(25, $maxHeight, $detalle["indicador_formula"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(20, $maxHeight, $detalle["meta_esperada"] . ' %', 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(35, $maxHeight, $fechaCumplimientoFormateada, 1, 'C', false, 1, '', '', true);




            $contador++;
            $pesoIncrementable += $detalle['peso'];
            $contenedorAlto += $maxHeight;
        }


        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->Cell(49, $altoCeldaDetalleRevision, 'Total', 1, 0, 'C', true);
        $pdf->Cell(10, $altoCeldaDetalleRevision, $pesoIncrementable . ' % ', 1, 0, 'C', false);






        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CONTENEDOR DE FIRMAS!
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // Configuraciones generales
        $pdf->SetFont('helvetica', 'B', 6);

        // Contenedor izquierdo
        $pdf->SetY(-50); // Posiciona en la parte inferior de la página
        $pdf->SetX(15); // Margen izquierdo

        $pdf->MultiCell(130, 12.5, '', 1, 'C', 0, 0, '', '', true);

        $IdentificacionColaborador = $dataObjCabecera[0]['documento_numero'];
        $IdentificacionJefe = $dataJefe[0]["codigo_identificacion"];
        
        // Ruta al archivo original
        $rutaOriginal = __DIR__ . '/../../../sgr/vistas/com/docs/firmas/' . $IdentificacionColaborador . '.png';

        if (file_exists($rutaOriginal)) {
            // Ruta para guardar la nueva imagen sin fondo
            $rutaNueva = __DIR__ . '/firma_sin_fondo.png';

            // Lista de colores objetivo (blanco y gris claro)
            $coloresObjetivo = [
                [255, 255, 255],
                [129, 142, 139]
            ];
            $tolerancia = 100; // Rango de tolerancia 

            // Eliminar fondo gris
            $this->quitarFondoPorColores($rutaOriginal, $rutaNueva, $coloresObjetivo, $tolerancia);

            // Insertar la nueva imagen en el PDF
            $pdf->Image($rutaNueva, 60, $pdf->GetY() - 7, 35, 20, 'PNG');
        } else {
        }

        $pdf->Ln();
        $pdf->MultiCell(130, 3, 'Firma del colaborador/a', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->MultiCell(35, 3, 'Nombre completo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, $dataObjCabecera[0]['nombre_apellido'], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->MultiCell(35, 3, 'Cargo:', 1, 'L', 0, 0, '', '', true);
        $pdf->SetFont('helvetica', '', 6);
        $pdf->MultiCell(95, 3, $dataObjCabecera[0]['cargo_descripcion'], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(35, 3, 'Fecha :', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, '', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 3, '', 0, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 10, 'Habiendo conocido los objetivos individuales del cargo para el presente periodo, me comprometo a buscar la mejora continua de mi desempeño y habilidades para alcanzar los objetivos fijados líneas arriba.', 0, 'C', 0, 0, '', '', true);


        // Contenedor derecho
        $pdf->SetY(-50); // Posiciona en la parte inferior de la página
        $pdf->SetX(155); // Margen derecho

        // Ruta al archivo original
        $rutaOriginal1 = __DIR__ . '/../../../sgr/vistas/com/docs/firmas/' . $IdentificacionJefe . '.png';
        if (file_exists($rutaOriginal1)) {
            // Ruta para guardar la nueva imagen sin fondo
            $rutaNueva1 = __DIR__ . '/firma_sin_fondo2.png';
            // Lista de colores objetivo (blanco y gris claro)
            $coloresObjetivo1 = [
                [255, 255, 255],
                [129, 142, 139]
            ];
            $tolerancia1 = 100; // Rango de tolerancia 

            // Eliminar fondo gris
            $this->quitarFondoPorColores($rutaOriginal1, $rutaNueva1, $coloresObjetivo1, $tolerancia1);

            // Insertar la nueva imagen en el PDF
            $pdf->Image($rutaNueva, 200, $pdf->GetY() - 7, 35, 20, 'PNG');
        } else {
        }
        
        $pdf->MultiCell(130, 12.5, '', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(130, 3, 'Firma del superior inmediato', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Nombre completo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3,  $dataJefe[0]["nombre_jefeGerente"], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Cargo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, $dataJefe[0]["cargo_jefeGerente"], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Fecha :', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, '', 1, 'C', 0, 0, '', '', true);

        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 3, '', 0, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 10, 'Los objetivos han sido asignados de acuerdo a la posición que ocupa el colaborador y a las necesidades que Zeus debe atender con prioridad. Yo, como superior inmediato, me comprometo a darle seguimiento y apoyo en cada una de las consultas que el colaborador pueda tener.', 0, 'C', 0, 0, '', '', true);


        // Guardar el PDF en lugar de enviarlo directamente al navegador
        $pdf->Output($url, 'F'); // 'F' para salvar el archivo en lugar de descargarlo

        return $pdfNombre;
    }






    public function exportarPDFObjetivoRevisionAnual($id)
    {
        $respuesta = new stdClass();
        $data = new stdClass();

        $idEvaluacionObjetivo = $id;

        $data->evaluacionObjetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);

        $data->evaluacion_objetivo_detalles = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);



        $hoy = date("Y_m_d_H_i_s");
        $pdf = 'EvaluacionObjetivo_' . $hoy . '.pdf';


        $url = __DIR__ . '/../../vistas/com/Objetivos/documentosPDF/' . $pdf;




        if (ObjectUtil::isEmpty($data)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            $nombre = $this->generarDocumentoPDF($url, $data, $pdf);
        }

        $respuesta->url = $url;
        $respuesta->nombre = $nombre;
        $respuesta->pdf = $pdf;
        return $respuesta;
    }

    private function generarDocumentoPDF($url, $data, $pdfNombre)
    {
        $dataObjCabecera = $data->evaluacionObjetivo;

        $dataObjDetalles = $data->evaluacion_objetivo_detalles;

        $pdf = new TCPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetMargins('15', '15',  '15');

        // Configurar el documento PDF
        $pdf->SetCreator('Imagina Technologies S.A.C.');
        $pdf->SetAuthor('Imagina Technologies S.A.C.');
        $pdf->SetTitle('Evaluación Objetivo' . $dataObjCabecera[0]["nombre_apellido"]);

        // Configurar la fuente del encabezado
        $PDF_FONT_SIZE_MAIN = 9;
        $pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', $PDF_FONT_SIZE_MAIN));


        // Desactivar el encabezado
        $pdf->setPrintHeader(false); // Desactivar encabezado

        // Desactivar el pie de página
        $pdf->setPrintFooter(false); // Desactivar pie de página
        // Configurar los márgenes
        $pdf->SetHeaderMargin(0); // Eliminar el margen del encabezado
        $pdf->SetFooterMargin(0); // Eliminar el margen del pie de página

        // Establecer el auto breaking de las líneas
        $pdf->SetAutoPageBreak(TRUE, 10);

        // Configurar el factor de escala de imagen
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // Agregar una página
        $pdf->AddPage();



        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // ENCABEZADO
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // Establecer la fuente

        $xPosition = 15; // Posición X constante para todos los textos
        $yPosition = 10; // Posición Y inicial

        // Añadir el primer dato en negrita y color rojo
        $pdf->SetTextColor(255, 0, 0);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, strtoupper($dataObjCabecera[0]['alias']), 0, 1, 'L');

        // Restablecer el color del texto y la fuente a los valores predeterminados para el resto del contenido
        $pdf->SetTextColor(0, 0, 0); // Negro

        // Añadir el segundo dato debajo del primero
        $yPosition += 3; // Ajuste vertical para el segundo dato
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, 'EVALUACIÓN OBJETIVO', 0, 1, 'L');


        // Añadir el tercer dato debajo del segundo
        $yPosition += 3; // Ajuste vertical para el tercer dato
        $pdf->SetXY($xPosition, $yPosition);
        $pdf->Cell(0, 2, 'Talento Humano', 0, 1, 'L');


        $empresa_id = $dataObjCabecera[0]['empresa_id'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic_pdf.png';
        } else if ($empresa_id == 4) {
            $empresa = 'zeus-logo_pdf.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura_pdf.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican_pdf.png';
        }


        $rutaImagen = __DIR__ . '/../../vistas/images/' . $empresa;
        $pdf->Image($rutaImagen, 250, 2, 30, 0, '', '', 'T', false, 700, '', false, false, 0, false, false, false);




        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // RECTANGUNLO
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        // Ajustar la posición para el rectángulo
        $rectY = $yPosition + 7;
        $rectHeight = 6;
        $rectWidth = 270;

        // Dibujar el rectángulo de color rojo
        $pdf->SetFillColor(68, 84, 106); // Color de relleno rojo
        $pdf->Rect($xPosition, $rectY, $rectWidth, $rectHeight, 'F'); // Dibuja el rectángulo con relleno

        // Agregar el texto dentro del rectángulo
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 10);

        // Configurar la posición y dimensiones del texto
        $pdf->SetXY($xPosition, $rectY);
        $pdf->Cell($rectWidth, $rectHeight, 'EVALUACIÓN OBJETIVO', 0, 0, 'C'); // 'C' para centrar horizontalmente

        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CABECERA INFORMACION
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        $pdf->Ln(10);

        $alto = 5;
        $anchoContenido = 60;
        $ancho1 = 25;
        $ancho = 35;

        $pdf->SetFont('helvetica', 'B', 5);

        // Crear una celda con borde, texto centrado y relleno
        $pdf->SetFillColor(68, 84, 106);
        $pdf->Cell($ancho1, $alto, 'Nombres y apellidos	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['nombre_apellido'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno negro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'DNI		', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['documento_numero'], 1, 1, 'L');


        // formatear fecha d/m/y
        $fechaIngreso = $dataObjCabecera[0]['fecha_ingreso'];
        $date = new DateTime($fechaIngreso);
        $fechaFormateada = $date->format('d/m/y');

        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetFillColor(68, 84, 106); // Color de relleno negro
        $pdf->Cell($ancho1, $alto, 'Cargo', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['cargo_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Fecha ingreso		', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $fechaFormateada, 1, 1, 'L');


        $personaId = (int)$dataObjCabecera[0]['persona_id'];
        $dataJefe = Objetivo::create()->obtenerJefeACargo($personaId);
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho1, $alto, 'Área	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['area_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Nombre del superior inmediato', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataJefe[0]["nombre_jefeGerente"], 1, 1, 'L');


        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho1, $alto, 'Área	', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['area_descripcion'], 1, 0, 'L');
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell($ancho, $alto, 'Período de evaluación:', 1, 0, 'L', true);
        $pdf->SetTextColor(0, 0, 0); // Color del texto negro
        $pdf->Cell($anchoContenido, $alto, $dataObjCabecera[0]['periodo'], 1, 1, 'L');


        $pdf->Ln(2.5);


        $pdf->Cell(0, 2, 'Recuerda que:', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 6);
        $pdf->Cell(0, 2, '1. La definición de los objetivos en lo más importante. Dichos objetivos deben estar alineados a los de tu área y a los de Olympic.', 0, 1, 'L');
        $pdf->Cell(0, 2, '2. Si tienes problemas en definir el indicador, regresa siempre al objetivo, es muy probable que no lo puedas definir porque el objetivo no es claro.', 0, 1, 'L');
        $pdf->Cell(0, 2, '3. La meta debe ser difícil pero alcanzable.', 0, 1, 'L');
        $pdf->Cell(0, 2, '4. Los pesos deben sumar en total 100%.', 0, 1, 'L');
        $pdf->Ln(3);









        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CABECERA DETALLE OBJETIVOS PLANIFICADOS AZUL 
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        $altoCeldaDetalle = 8;
        $altoCeldaDetalleRevision = 4;
        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->SetTextColor(255, 255, 255); // Color del texto blanco
        $pdf->Cell(5, $altoCeldaDetalle, 'N°', 1, 0, 'C', true);

        $pdf->Cell(44, $altoCeldaDetalle, 'Objetivo', 1, 0, 'C', true);

        $pdf->Cell(10, $altoCeldaDetalle, 'Peso %', 1, 0, 'C', true);

        $pdf->Cell(25, $altoCeldaDetalle, 'Indicador', 1, 0, 'C', true);
        $pdf->Cell(25, $altoCeldaDetalle, 'Formula del indicador', 1, 0, 'C', true);
        $pdf->Cell(20, $altoCeldaDetalle, 'Meta esperada', 1, 0, 'C', true);
        $pdf->Cell(35, $altoCeldaDetalle, 'Fecha de cumplimiento de meta', 1, 1, 'C', true);


        $pdf->SetFillColor(242, 242, 242); // Color de relleno azul claro
        $pdf->SetTextColor(0, 0, 0); // Color del texto blanco
        $pdf->Cell(164, 3.3, 'Individuales', 1, 1, 'C', true);




        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CABECERA DETALLE OBJETIVOS ANUAL VERDE
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%



        $pdf->SetFillColor(51, 153, 102); // Color de relleno azul claro
        $pdf->MultiCell(91, 4.6, 'Revisión Anual', 1, 'C', true, 0, 189, 71.2);


        $pdf->MultiCell(21, 3.3, 'Meta lograda ', 1, 'C', true, 0, 189, 75.8);
        $pdf->MultiCell(30, 3.3, 'Puntaje obtenido %', 1, 'C', true, 0, 210, 75.8);
        $pdf->MultiCell(40, 3.3, 'Comentarios de la revisión', 1, 'C', true, 1, 240, 75.8);


        $pdf->SetFillColor(242, 242, 242); // Color de relleno azul claro
        $pdf->SetTextColor(0, 0, 0); // Color del texto blanco
        $pdf->MultiCell(91, 3.3, 'Individuales', 1, 'C', true, 1, 189, 79.3);




        $altoCeldaDetalle = 8;
        $contador = 1;
        $pesoIncrementable = 0;
        $contenedorAlto = 0;
        $limiteAltura = 70; // Límite de altura para agregar una nueva página
        $posYInicial = 82.5; // Posición y inicial, ajusta según sea necesario
        foreach ($dataObjDetalles as $detalle) {
            // Calcular la altura máxima necesaria para la fila
            $maxHeight = $altoCeldaDetalle; // Altura mínima de la celda

            $fechaCumplimiento = $detalle['meta_fecha_cumplimiento'];
            $date = new DateTime($fechaCumplimiento);
            $fechaCumplimientoFormateada = $date->format('d/m/y');

            // Calcular el alto necesario para cada columna
            $pdf->SetFont('helvetica', '', 6); // Asegúrate de usar la misma fuente y tamaño
            $h1 = $pdf->getStringHeight(5, $contador);
            $h2 = $pdf->getStringHeight(44, $detalle["descripcion"]);
            $h3 = $pdf->getStringHeight(10, $detalle["peso"] . ' %');
            $h4 = $pdf->getStringHeight(25, $detalle["indicador"]);
            $h5 = $pdf->getStringHeight(25, $detalle["indicador_formula"]);
            $h6 = $pdf->getStringHeight(20, $detalle["meta_esperada"] . ' %');
            $h7 = $pdf->getStringHeight(35, $fechaCumplimientoFormateada);

            $h8 = $pdf->getStringHeight(21, $detalle["meta_lograda"]);
            $h9 = $pdf->getStringHeight(30, $detalle['meta_puntaje_obtenido']);
            $h10 = $pdf->getStringHeight(40,  $detalle['meta_comentario_revision']);


            // Determinar el alto máximo de la fila
            $maxHeight = max($h1, $h2, $h3, $h4, $h5, $h6, $h7, $h8, $h9, $h10);

            // Verificar si se ha alcanzado el límite de altura
            if ($contenedorAlto + $maxHeight > $limiteAltura) {
                $pdf->AddPage(); // Agregar una nueva página
                $contenedorAlto = 0; // Reiniciar el contenedor de altura para la nueva página
                $posYInicial = $pdf->GetY(); // Reiniciar la posición y para la nueva página
            }

            // Calcular la posición y en función del contenedor de altura actual
            $posY = $posYInicial + $contenedorAlto;

            // Dibujar cada celda con la altura calculada
            $pdf->MultiCell(5, $maxHeight, $contador, 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(44, $maxHeight, $detalle["descripcion"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(10, $maxHeight, $detalle["peso"] . ' %', 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(25, $maxHeight, $detalle["indicador"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(25, $maxHeight, $detalle["indicador_formula"], 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(20, $maxHeight, $detalle["meta_esperada"] . ' %', 1, 'C', false, 0, '', '', true);
            $pdf->MultiCell(35, $maxHeight, $fechaCumplimientoFormateada, 1, 'C', false, 1, '', '', true);


            $pdf->MultiCell(21, $maxHeight, $detalle["meta_lograda"] == '' ? '0 %' : ($detalle["meta_lograda"] . ' %'), 1, 'C', true, 0, 189, $posY);
            $pdf->MultiCell(30, $maxHeight, $detalle['meta_puntaje_obtenido'] == '' ? '0 %' : ($detalle['meta_puntaje_obtenido'] . ' %'), 1, 'C', true, 0, 210, $posY);
            $pdf->MultiCell(40, $maxHeight,  $detalle['meta_comentario_revision'], 1, 'C', true, 1, 240, $posY);

            $contador++;
            $pesoIncrementable += $detalle['peso'];
            $contenedorAlto += $maxHeight;
        }


        $pdf->SetFillColor(68, 84, 106); // Color de relleno azul claro
        $pdf->Cell(49, $altoCeldaDetalleRevision, 'Total', 1, 0, 'C', true);
        $pdf->Cell(10, $altoCeldaDetalleRevision, $pesoIncrementable . ' % ', 1, 0, 'C', false);






        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%
        // CONTENEDOR DE FIRMAS!
        // %%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%%

        // Configuraciones generales
        $pdf->SetFont('helvetica', 'B', 6);

        // Contenedor izquierdo
        $pdf->SetY(-50); // Posiciona en la parte inferior de la página
        $pdf->SetX(15); // Margen izquierdo

        $pdf->MultiCell(130, 12.5, '', 1, 'C', 0, 0, '', '', true);
       

        $IdentificacionColaborador = $dataObjCabecera[0]['documento_numero'];
        $IdentificacionJefe = $dataJefe[0]["codigo_identificacion"];

        // Ruta al archivo original
        $rutaOriginal = __DIR__ . '/../../../sgr/vistas/com/docs/firmas/' . $IdentificacionColaborador . '.png';

        if (file_exists($rutaOriginal)) {
            // Ruta para guardar la nueva imagen sin fondo
            $rutaNueva = __DIR__ . '/firma_sin_fondo.png';

            // Lista de colores objetivo (blanco y gris claro)
            $coloresObjetivo = [
                [255, 255, 255],
                [129, 142, 139]
            ];
            $tolerancia = 100; // Rango de tolerancia 

            // Eliminar fondo gris
            $this->quitarFondoPorColores($rutaOriginal, $rutaNueva, $coloresObjetivo, $tolerancia);

            // Insertar la nueva imagen en el PDF
            $pdf->Image($rutaNueva, 60, $pdf->GetY() - 7, 35, 20, 'PNG');
        } else {
        }




        $pdf->Ln();
        $pdf->MultiCell(130, 3, 'Firma del colaborador/a', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->MultiCell(35, 3, 'Nombre completo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, $dataObjCabecera[0]['nombre_apellido'], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->MultiCell(35, 3, 'Cargo:', 1, 'L', 0, 0, '', '', true);
        $pdf->SetFont('helvetica', '', 6);
        $pdf->MultiCell(95, 3, $dataObjCabecera[0]['cargo_descripcion'], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);

        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(35, 3, 'Fecha :', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, '', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 3, '', 0, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(15);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 10, 'Habiendo conocido los objetivos individuales del cargo para el presente periodo, me comprometo a buscar la mejora continua de mi desempeño y habilidades para alcanzar los objetivos fijados líneas arriba.', 0, 'C', 0, 0, '', '', true);


        // Contenedor derecho
        $pdf->SetY(-50); // Posiciona en la parte inferior de la página
        $pdf->SetX(155); // Margen derecho

        $pdf->MultiCell(130, 12.5, '', 1, 'C', 0, 0, '', '', true);
        // Ruta al archivo original
        $rutaOriginal1 = __DIR__ . '/../../../sgr/vistas/com/docs/firmas/' . $IdentificacionJefe . '.png';
        if (file_exists($rutaOriginal1)) {
            // Ruta para guardar la nueva imagen sin fondo
            $rutaNueva1 = __DIR__ . '/firma_sin_fondo2.png';
            // Lista de colores objetivo (blanco y gris claro)
            $coloresObjetivo1 = [
                [255, 255, 255],
                [129, 142, 139]
            ];
            $tolerancia1 = 100; // Rango de tolerancia 

            // Eliminar fondo gris
            $this->quitarFondoPorColores($rutaOriginal1, $rutaNueva1, $coloresObjetivo1, $tolerancia1);

            // Insertar la nueva imagen en el PDF
            $pdf->Image($rutaNueva, 200, $pdf->GetY() - 7, 35, 20, 'PNG');
        } else {
        }


        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(130, 3, 'Firma del superior inmediato', 1, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Nombre completo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3,  $dataJefe[0]["nombre_jefeGerente"], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Cargo:', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, $dataJefe[0]["cargo_jefeGerente"], 1, 'L', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->MultiCell(35, 3, 'Fecha :', 1, 'L', 0, 0, '', '', true);
        $pdf->MultiCell(95, 3, '', 1, 'C', 0, 0, '', '', true);

        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 3, '', 0, 'C', 0, 0, '', '', true);
        $pdf->Ln();
        $pdf->SetX(155);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->MultiCell(130, 10, 'Los objetivos han sido asignados de acuerdo a la posición que ocupa el colaborador y a las necesidades que Zeus debe atender con prioridad. Yo, como superior inmediato, me comprometo a darle seguimiento y apoyo en cada una de las consultas que el colaborador pueda tener.', 0, 'C', 0, 0, '', '', true);



































        // Guardar el PDF en lugar de enviarlo directamente al navegador
        $pdf->Output($url, 'F'); // 'F' para salvar el archivo en lugar de descargarlo

        return $pdfNombre;
    }


    private function quitarFondoPorColores($rutaOriginal, $rutaNueva, $coloresObjetivo, $tolerancia)
    {
        // Cargar la imagen original
        $imagen = imagecreatefrompng($rutaOriginal);

        // Obtener dimensiones
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        // Crear una nueva imagen con transparencia
        $imagenTransparente = imagecreatetruecolor($ancho, $alto);
        imagesavealpha($imagenTransparente, true);
        $fondoTransparente = imagecolorallocatealpha($imagenTransparente, 0, 0, 0, 127);
        imagefill($imagenTransparente, 0, 0, $fondoTransparente);

        // Procesar cada píxel
        for ($x = 0; $x < $ancho; $x++) {
            for ($y = 0; $y < $alto; $y++) {
                $color = imagecolorat($imagen, $x, $y);
                $colores = imagecolorsforindex($imagen, $color);

                // Verificar si el color está dentro del rango de cualquier color objetivo
                $esColorObjetivo = false;
                foreach ($coloresObjetivo as $colorObjetivo) {
                    list($rObjetivo, $gObjetivo, $bObjetivo) = $colorObjetivo;

                    // Calcular diferencia
                    $diferencia = abs($colores['red'] - $rObjetivo) +
                        abs($colores['green'] - $gObjetivo) +
                        abs($colores['blue'] - $bObjetivo);

                    if ($diferencia <= $tolerancia) {
                        $esColorObjetivo = true;
                        break;
                    }
                }

                if ($esColorObjetivo) {
                    // Color dentro del rango: hacerlo transparente
                    imagesetpixel($imagenTransparente, $x, $y, $fondoTransparente);
                } else {
                    // Mantener el color original
                    imagesetpixel($imagenTransparente, $x, $y, $color);
                }
            }
        }

        // Guardar la nueva imagen con transparencia
        imagepng($imagenTransparente, $rutaNueva);

        // Liberar memoria
        imagedestroy($imagen);
        imagedestroy($imagenTransparente);
    }
}
