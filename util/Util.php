<?php

/**
 * Description of Util
 *
 * @author cheredia
 * @version 1.0
 * @copyright (c) 2013, IMAGINA TECHNOLOGIES S.A.C.
 */
include_once __DIR__ . '/../util/Configuraciones.php';

class Util
{

    /**
     * Genera un codigo aleatorio de longitud especificada.
     * 
     * @author cheredia
     * @param int $lenght
     * @return string
     */
    static public function generateCode($lenght = 8)
    {
        $str = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz1234567890";
        $code = "";
        for ($i = 0; $i < $lenght; $i++) {
            $code .= substr($str, rand(0, 62), 1);
        }
        return $code;
    }

    /**
     * Crea un objeto StdClass a partir de un array con valores
     * 
     * @param Array $object_as_array array con los keys y values que se transformarán en las propiedades del StdClass
     * @return null|\stdClass
     * 
     * 
     */
    static public function newStdClass($object_as_array)
    {
        if (ObjectUtil::isEmpty($object_as_array))
            return null;

        $object = new stdClass();

        foreach ($object_as_array as $key => $value) {
            $property = $value;

            if (ObjectUtil::isNumber($value)) {
                if (stripos($value, ".") === FALSE) {
                    $property = intval($value);
                } else {
                    $property = floatval($value);
                }
            }

            $object->{$key} = $property;
        }

        return $object;
    }

    /**
     * Metodo para ordenar arreglos, que representan tablas de la base de datos.
     * 
     * @author cheredia <cheredia@imaginatecperu.com> 
     * @param type $arrayRecords
     * @param type $campo
     * @param type $desc
     * @return array
     */
    static public function sortArrayTabla($arrayRecords, $campo, $orden = Order::asc)
    {
        $hash = array();

        foreach ($arrayRecords as $keyR => $record) {
            $hash[$record[$campo] . '-' . $keyR] = $record;
        }

        ($orden == Order::desc) ? krsort($hash) : ksort($hash);

        $arrayRecords = array();
        foreach ($hash as $record) {
            $arrayRecords[] = $record;
        }

        return $arrayRecords;
    }

    static public function crearCookie($usu_ad)
    {
        setcookie(Configuraciones::COOKIE_NAME_SID, self::encripta($usu_ad), time() + Configuraciones::TIME_OUT, "/");
    }

    static public function borrarCookie()
    {
        setcookie(Configuraciones::COOKIE_NAME_SID, "", time() - 360000, "/");
        unset($_COOKIE[Configuraciones::COOKIE_NAME_SID]);
    }

    static public function encripta($string)
    {
        $output = false;
        $encrypt_method = "AES-256-CBC";
        $secret_iv = 'This is iv';
        $key = "bcb04b7e103a0cd8b54763051cef08bc55abe029fdebae5e1d417e2ffb2a00a3";
        // hash
        $key = hash('sha256', $key);
        // iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
        $iv = substr(hash('sha256', $secret_iv), 0, 16);
        $output = openssl_encrypt($string, $encrypt_method, $key, 0, $iv);
        $output = base64_encode($output);
        return $output;
    }

    static public function desencripta($string)
    {
        $output = false;
        $encrypt_method = "AES-256-CBC";
        $secret_iv = 'This is iv';
        $key = "bcb04b7e103a0cd8b54763051cef08bc55abe029fdebae5e1d417e2ffb2a00a3";
        // hash
        $key = hash('sha256', $key);
        // iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
        $iv = substr(hash('sha256', $secret_iv), 0, 16);
        $output = openssl_decrypt(base64_decode($string), $encrypt_method, $key, 0, $iv);
        return $output;
    }

    static public function base64ToImage($Base64Img)
    {
        list(, $Base64Img) = explode(';', $Base64Img);
        list(, $Base64Img) = explode(',', $Base64Img);
        $Base64Img = base64_decode($Base64Img);
        return $Base64Img;
    }

    static public function convertirArrayXCadena($array)
    {

        $cadena = '';

        if (!empty($array)) {
            //$cadena = '';
            for ($i = 0; count($array) > $i; $i++) {
                $cadena .= '(' . $array[$i] . '),';
            }
            if (!empty($cadena)) {
                $cadena = substr($cadena, 0, -1);
                return $cadena;
            } else {
                return $cadena;
            }
        }
        return $cadena;
    }

    static public function fromArraytoString($array)
    {

        $cadena = '';

        if (!empty($array)) {
            //$cadena = '';
            for ($i = 0; count($array) > $i; $i++) {
                $cadena .= '' . $array[$i] . ',';
            }
            if (!empty($cadena)) {
                $cadena = substr($cadena, 0, -1);
                return $cadena;
            } else {
                return $cadena;
            }
        }
        return $cadena;
    }

    static public function convertirArrayEnCadena($array)
    {
        return (empty($array)) ? '' : implode(",", $array);
    }

    static public function normaliza($cadena)
    {
        $originales = 'ÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖØÙÚÛÜÝÞßàáâãäåæçèéêëìíîïðñòóôõöøùúûýýþÿŔŕ';
        $modificadas = 'aaaaaaaceeeeiiiidnoooooouuuuybsaaaaaaaceeeeiiiidnoooooouuuyybyRr';
        $cadena = utf8_decode($cadena);
        $cadena = strtr($cadena, utf8_decode($originales), $modificadas);
        $cadena = strtolower($cadena);
        return utf8_encode($cadena);
    }

    static public function diasTranscurridos($fechaI, $fechaF)
    {
        //        diasTranscurridos('2012-07-01','2012-07-18');
        $dias = (strtotime($fechaI) - strtotime($fechaF)) / 86400;
        $dias = abs($dias);
        $dias = floor($dias);
        return $dias;
    }

    static public function eliminarTodosLosEspaciosEnBlanco($cadena)
    {
        if (!ObjectUtil::isEmpty($cadena)) {
            $cadena = trim($cadena);
            $cadena = preg_replace('/\s+/', '', $cadena);
        } else {
            $cadena = '';
        }
        return $cadena;
    }

    static public function filtrarArrayPorColumnaTrimCorchete($array, $nombreColumnaBusqueda, $valorBusqueda)
    {
        $arrayRespuesta = array();
        if (!is_array($array)) {
            // Sin datos (p. ej. una evaluación sin preguntas): lista vacía en lugar de un error
            return $arrayRespuesta;
        }
        $consulta = "";
        if (is_string($nombreColumnaBusqueda) || is_numeric($nombreColumnaBusqueda)) {
            $consulta = "\$arrayRespuesta = array_filter(\$array, function (\$item) { return trim(\$item['$nombreColumnaBusqueda']) == trim('$valorBusqueda'); });";
            eval($consulta);
        } elseif (is_array($nombreColumnaBusqueda)) {
            $consulta .= "\$arrayRespuesta = array_filter(\$array, function (\$item) { return trim(\$item['$nombreColumnaBusqueda[0]']) == trim('$valorBusqueda[0]'); }); \n";
            for ($i = 1; $i < count($nombreColumnaBusqueda); $i++) {
                $consulta .= "\$arrayRespuesta = array_filter(\$arrayRespuesta, function (\$item) { return trim(\$item['$nombreColumnaBusqueda[$i]']) == trim('$valorBusqueda[$i]'); }); \n";
            }
            eval($consulta);
        }
        return array_merge($arrayRespuesta);
    }
    static public  function validacionLDAPS($param1, $param2){
        // Ejecuta el script Python y obtiene la salida
        $comando ="C:\Users\Administrator\AppData\Local\Programs\Python\Python312\python.exe C:/certs/ValidacionLDAPS.py $param1 $param2";
        // Descriptores de pipes para interactuar con el proceso
        $descriptorspec = array(
            0 => array("pipe", "r"),  // stdin
            1 => array("pipe", "w"),  // stdout
            2 => array("pipe", "w")   // stderr
        );
        // Abre el proceso
        $proceso = proc_open($comando, $descriptorspec, $pipes);
        // Verifica si el proceso se ha abierto correctamente
        if (is_resource($proceso)) {
            // Leer la salida estándar
            $salida = stream_get_contents($pipes[1]);
            // Leer los errores (si los hay)
            $errores = stream_get_contents($pipes[2]);
            // Cierra los pipes y el proceso
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proceso);
            // Muestra la salida y errores
            $respuestaSalida = explode("|",str_replace(['"', "\n"], '',$salida));
        } else {
            echo "No se pudo abrir el proceso.";
        }
        return $respuestaSalida[1];
    }
}
