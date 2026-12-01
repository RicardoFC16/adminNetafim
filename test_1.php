<?php

try {
    echo "try";
    echo file_get_contents("http://www.apifact.facturasunat.com/EfacturaWs.asmx");
    //$client = new SoapClient("http://www.apifact.facturasunat.com/EfacturaWs.asmx?WSDL");
    //$resultado = $client->consultarEstadoServicio()->consultarEstadoServicioResult; 
    //echo "hola";
    //var_dump($resultado);
} catch (SoapFault $e) {
    echo "error";
    var_dump($e->getMessage());
    //print_r($client);
    //echo json_encode($client);
    //var_dump($e);
    // or other error handling
}
