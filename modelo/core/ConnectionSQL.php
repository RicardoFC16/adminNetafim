<?php

require_once __DIR__ . '/../exceptions/ModeloException.php';

class ConnectionSql {

    private $host = '10.10.100.144';
//    private $dbname = 'BDSINCRODEV';
    private $dbname = 'BDSINCRODEV';
    private $username = 'Imaginatec';
    private $password = 'Ecosac20199';

    /**
     *
     * @var PDO
     */
    private $con;
//    private $time_zone = '-05:00';
    //Variable de Comando
    private $sp_name;
//    private $sp_fields;
    private $sp_params;
//    private $sp_order;
//    private $sp_where;
//    private $sp_where_agrupador;
    //Variables internas de la clase
    public $last_query = '';
//    public $last_error = array();
    public $has_error = FALSE;

//    public $last_id = 0;
    //Objecto de instancia


    public function __construct() {
        $this->connect();
    }

    public function __destruct() {
        $this->clearConnection();
        //$this->destruir();
    }

    public function clearConnection() {
        $this->con = NULL;
    }

    private function connect() {
        try {
            $connectionInfo = array("Database" => $this->dbname, "UID" => $this->username, "PWD" => $this->password);

            $this->con = sqlsrv_connect($this->host, $connectionInfo);

            if (!$this->con) {
                throw new ModeloException("No fue posible realizar la conexión con la base de datos");

//                $errores = sqlsrv_errors();
//                var_dump($errores);
            }
        } catch (Exception $e) {
            throw new ModeloException("No fue posible realizar la conexión con la base de datos");
        }
    }

    public function getConeccion() {
        return $this->con;
    }

    public function commandPrepare($sp_name) {
        $this->sp_name = $sp_name;
        $this->sp_params = array();
    }

    function commandAddParameter($key, $value) {
        $this->sp_params[$key] = $this->formatQuoteValue($value);
    }

    private function formatQuoteValue($v) {
        switch (gettype($v)) {
            case "integer":
            case "double":
            case "boolean":
                return $v;
            case "NULL":
                return null;
            case "string":
//                $v = mysql_real_escape_string($v);
                return $v;
            default :
        }
    }

    function commandGetData() {
        try {
            $this->has_error = FALSE;
//            $this->last_query = $this->sp_name;
            $strParams = "";

            for ($iParams = count($this->sp_params); $iParams > 0; $iParams--) {
                $strParams = $strParams . "?,";
            }
            $strParams = substr($strParams, -1 * strlen($strParams), (strlen($strParams) - 1));

//            $this->connect();
            $sentenciasSp = "{call $this->sp_name($strParams)}";

            //---- SQL ----
            $params = array();

            foreach ($this->sp_params as $index => $item) {
                array_push($params, $item);
            }

            /* Execute the query. */
            $stmt = sqlsrv_query($this->con, $sentenciasSp, $params);
            if ($stmt === false) {
                $mensajeError = $this->obtenerMensajeError();
                throw new ModeloException('Error al ejecutar el procedimiento ' . $this->sp_name . ' ' . $mensajeError);
//                die(print_r(sqlsrv_errors(), true));
            }
//            echo "Rows affectd: " . sqlsrv_rows_affected($stmt) . "-----\n";

            $filasAfectas = sqlsrv_rows_affected($stmt);

//            $next_result = sqlsrv_next_result($stmt);
            if ($filasAfectas == -1) {
                $next_result = TRUE;
            } else {
                $next_result = sqlsrv_next_result($stmt);
            }

            $data = array();

            if ($next_result) {
                while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                    array_push($data, $row);
                }
            } elseif (is_null($next_result)) {
//                echo "No more results.\n";
            } else {
//                echo "Error in moving to next result.\n";
//                die(print_r(sqlsrv_errors(), true));
            }

            /* Free statement and connection resources. */
            sqlsrv_free_stmt($stmt);
            sqlsrv_close($this->con);

            //---- FIN SQL ----

            return $data;
        } catch (Exception $e) {
            throw new ModeloException($e->getMessage());
        }
    }

    function obtenerMensajeError() {
        $errores = sqlsrv_errors();

        $errorCadena = '';
        if (!ObjectUtil::isEmpty($errores)) {
            foreach ($errores as $error) {
//                $errorCadena .= "SQLSTATE: " . $error['SQLSTATE'] . "<br/>";
//                $errorCadena .= "Código: " . $error['code'] . "<br/>";
                $errorCadena .= "Mensaje: " . $error['message'] . "<br/>";
            }
        }

        return $errorCadena;
    }

}
