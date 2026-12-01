<?php
require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/*
 * @author Christopher Heredia <cheredia@imaginatecperu.com>
 * @version 1.0
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 * @abstract Clase donde se implementará el Componente
 */
class Usuario extends ModeloBase
{

    const DEFAULT_ALIAS = "usuario";

    public function __construct()
    {
        parent::__construct();
        $this->schema_name = Schema::cbp;
        $this->table_name = 'usuario';
        $this->fields = array(
            'id',
            'persona_id',
            'usuario',
            'clave',
            'estado',
            'visible',
            'fec_creacion',
            'usu_creacion'
        );
    }
    /**
     * 
     * @return Usuario
     */
    static function create()
    {
        return parent::create();
    }

    public function getUsuarioID($usuario)
    {
        $this->commandPrepare("sp_usuario_getId");
        $this->commandAddParameter(":vin_cod_ad", $usuario);
        return $this->commandGetData();
    }

    /**
     * @todo obtiene todos los usuarios
     * @return array
     */
    public function getAll()
    {
        $this->commandPrepare("sp_usuario_getAll");
        return $this->commandGetData();
    }

    /**
     * @todo obtiene todos los usuarios que pueden participar en el succession planing
     * @return array
     */
    public function getAllParticipantes($usuarioId)
    {
        $this->commandPrepare("sp_usuario_getAllParticipantes");
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioId);
        return $this->commandGetData();
    }
    /**
     * @todo obtiene todos los usuarios que pueden participar en el succession planing
     * @return array
     */
    public function getAllParticipantesPorAnio($anioId, $usuarioId)
    {
        $this->commandPrepare("sp_usuario_getAllParticipantesPorAnio");
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioId);
        $this->commandAddParameter(":vin_anio_id", $anioId);
        return $this->commandGetData();
    }

    public function getAllInfo()
    {
        $this->commandPrepare("sp_usuario_getAllInfo");
        return $this->commandGetData();
    }

    public function getAllHijos($usuarioId)
    {
        $this->commandPrepare("sp_usuario_getAllHijos");
        $this->commandAddParameter(":vin_id", $usuarioId);
        return $this->commandGetData();
    }

    public function guardarUsuario($usuarioCodAd, $estado, $usuarioCreacion)
    {
        $this->commandPrepare("sp_usuario_save");
        $this->commandAddParameter(":vin_cod_ad", $usuarioCodAd);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }


    public function getMenu($usuarioCodAd)
    {
        $this->commandPrepare("sp_usuario_getOpciones");
        $this->commandAddParameter(":vin_cod_ad", $usuarioCodAd);
        return $this->commandGetData();
    }

    public function getMenuPadre($usuarioCodAd)
    {
        $this->commandPrepare("sp_usuario_getOpcionesPadre");
        $this->commandAddParameter(":vin_cod_ad", $usuarioCodAd);
        return $this->commandGetData();
    }

    public function getMenuHijo($usuarioCodAd, $opcionIdPredecesor)
    {
        $this->commandPrepare("sp_usuario_getOpcionesHijo");
        $this->commandAddParameter(":vin_cod_ad", $usuarioCodAd);
        $this->commandAddParameter(":vin_opcion_id_predecesor", $opcionIdPredecesor);
        return $this->commandGetData();
    }
    public function getAllRecursos($usuarioCreacion)
    {
        $this->commandPrepare("sp_usuario_getAllRecursos");
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    public function delete($usuarioId)
    {
        $this->commandPrepare("sp_usuario_delete");
        $this->commandAddParameter(":vin_id", $usuarioId);
        return $this->commandGetData();
    }

    public function activar($usuarioId)
    {
        $this->commandPrepare("sp_usuario_activar");
        $this->commandAddParameter(":vin_id", $usuarioId);
        return $this->commandGetData();
    }


    public function getAllRegistrador($usuarioId)
    {
        $this->commandPrepare("sp_usuario_getAllRegistrador");
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioId);
        return $this->commandGetData();
    }

    public function getSucesores()
    {
        $this->commandPrepare('sp_sucesores_obtener');
        return $this->commandGetData();
    }

    //nuevas functions

    public function obtenerDatosPorUsuarioId($usuarioId)
    {
        $this->commandPrepare("sp_usuario_obtenerDatosPorUsuarioId");
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerUsuarioXid($usuarioId)
    {
        $this->commandPrepare('sp_obtenerUsuarioXid');
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);

        return $this->commandGetData();
    }

    public function obtenerUsuarios()
    {
        $this->commandPrepare('sp_asignar_revisor_obtenerUsuariosNoAsignados');
        return $this->commandGetData();
    }


    public function truncarTabla()
    {
        $this->commandPrepare('sp_truncate_table');
        return $this->commandGetData();
    }
    public function actualizarUsuariosAreasSubAreasJefesGerentes()
    {
        $this->commandPrepare('sp_actualizar_usuarios_excel_to_tableUsuarios');
        return $this->commandGetData();
    }


    public function insertUsuariosXMLToBD(
        $id_sap = 0,
        $gerencia,
        $area,
        $sub_area,
        $nombres,
        $genero,
        $fecha_ingreso,
        $dni,
        $jefe_directo,
        $ubicacion,
        $cargo,
        $nivel_jerarquico,
        $correo,
        $correo_personal
    ) {
        $this->commandPrepare("sp_usuarios_insertTableExcel");
        $this->commandAddParameter(":vin_id_sap", $id_sap == "" ? 0 : $id_sap);
        $this->commandAddParameter(":vin_gerencia", $gerencia);
        $this->commandAddParameter(":vin_area",  str_replace(',', '', $area));
        $this->commandAddParameter(":vin_sub_area",  str_replace(',', '', $sub_area));
        $this->commandAddParameter(":vin_nombres", str_replace(',', '', $nombres));
        $this->commandAddParameter(":vin_genero", $genero);
        $this->commandAddParameter(":vin_fecha_ingreso", $fecha_ingreso);
        $this->commandAddParameter(":vin_dni",  str_replace('.', '', $dni));
        $this->commandAddParameter(":vin_jefe_directo", $jefe_directo);
        $this->commandAddParameter(":vin_ubicacion", $ubicacion);
        $this->commandAddParameter(":vin_cargo", $cargo);
        $this->commandAddParameter(":vin_nivel_jerarquico", $nivel_jerarquico);
        $this->commandAddParameter(":vin_correo", $correo);
        $this->commandAddParameter(":vin_correo_personal", $correo_personal);
        return $this->commandGetData();
    }


    public function obtenerParticipantesRegistrados() {
        $this->commandPrepare("sp_obtenerUsuariosRegistradosEvaluacion");
        return $this->commandGetData();
    }
}
