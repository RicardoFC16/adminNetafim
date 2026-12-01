<?php

/**
 * Description of ConnectionMSSQL
 * Clase estatica que me permite gestionar las conexiones con BD Sql Server
 *
 * @author CHL007
 */
class ConnectionMSSQL {
    const SERVER = "localhost";
    const USER = "root";
    const PASS = "";
    const BD = "almacen";
    
//    const SERVER = "192.168.1.36";
//    const USER = "root";
//    const PASS = "root";
//    const BD = "9box";
    
    private $conn;
    private $rs;
    
    public function __construct() {
        $this->conectar();
    }
    
    public function conectar(){
        //create an instance of the  ADO connection object
        $this->conn = new COM("ADODB.Connection") or die("Cannot start ADO");
        //define connection string, specify database driver
        $connStr = "PROVIDER=SQLOLEDB;SERVER=" . $myServer . ";UID=" . $myUser . ";PWD=" . $myPass . ";DATABASE=" . $myDB;
        //open the connection to the database
        $conn->open($connStr);
    }
    
    public function ejecutar($sql){
        //execute the SQL statement and return records
        $this->rs = $conn->execute($sql);
        return $rs;
    }
    
    public function close(){
        $this->rs->Close();
        $this->conn->Close();
    }
}
