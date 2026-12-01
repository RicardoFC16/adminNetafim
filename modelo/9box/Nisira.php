<?php
require_once __DIR__."/../core/ModeloBase.php";
require_once __DIR__.'/../core/ConnectionMSSQL.php';

/**
 * Description of Colaborador
 * Conecta con la base de datos de Nisira 
 * 
 * @author CHL007
 */
class Nisira extends ModeloBase{
    const COLABORADOR_EXTRANJERO = "EXT";
    const COLABORADOR_EMPLEADO = "EMP";
    const COLABORADOR_PRACTICANTE = "PRA";
    const ODBC_NOMBRE = "nisira";
//    const ODBC_USUARIO = "imagina";
    const ODBC_USUARIO = "Imaginatec";
    const ODBC_CONTRASENIA = "Ecosac20199";
//    const ODBC_CONTRASENIA = "123";
    
    
    public function getDatosGenerales($dni){
        $conn = odbc_connect(self::ODBC_NOMBRE, self::ODBC_USUARIO, self::ODBC_CONTRASENIA);
        $stmt = "exec sp_data_doc_datosgenerales '$dni'";
        $res= odbc_exec($conn,$stmt) or die('Error en la ejecución.'.$stmt);
        $fila = odbc_fetch_array($res,0);
        odbc_close($conn);
        return $fila;
    }
    
    public function getDatosLaborales($dni){
        $conn = odbc_connect(self::ODBC_NOMBRE, self::ODBC_USUARIO, self::ODBC_CONTRASENIA);
        $stmt = "exec sp_data_datoslaborales '$dni'";
        $res= odbc_exec($conn,$stmt) or die('Error en la ejecución.'.$stmt);
        $fila = odbc_fetch_array($res,0);
        odbc_close($conn);
        return $fila;
    }
    
    public function getDNI($usuario){
        $conn = odbc_connect(self::ODBC_NOMBRE, self::ODBC_USUARIO, self::ODBC_CONTRASENIA);
        $stmt="select idcodigogeneral from PERSONAL_VARIABLES where IDVARIABLE = 'USR' AND VALOR = '$usuario'";
//        $stmt="select idcodigogeneral from PERSONAL_VARIABLES where IDVARIABLE = '004' AND idcodigogeneral = '00217629'";
        $res= odbc_exec($conn,$stmt) or die('Error en la ejecución.'.$stmt);
        $fila = odbc_fetch_array($res,0);
        odbc_close($conn);
        if($fila === false){
            return "";
        }
        $response = utf8_encode($fila['idcodigogeneral']);
        return $response;
    }
    
    public function getUsuario($dni){
        $conn = odbc_connect(self::ODBC_NOMBRE, self::ODBC_USUARIO, self::ODBC_CONTRASENIA);
        $stmt="select valor from PERSONAL_VARIABLES where IDVARIABLE = 'USR' AND idcodigogeneral  = '$dni'";
        $res= odbc_exec($conn,$stmt) or die('Error en la ejecución.'.$stmt);
        $response = "";
        $fila = odbc_fetch_array($res,0);
        $response = utf8_encode($fila['valor']);
        odbc_close($conn);
        
        return $response;
    }
}
