<?php

require_once __DIR__ . "/../models/Compra.php";
require_once __DIR__ . "/../utils/Response.php";

class CompraController {

    private $modelo;
    public function __construct() {
        $this->modelo = new Compra();
    }

    public function finalizar($usuario) {
        $resultado = $this->modelo->finalizar($usuario["id"]);
        if (isset($resultado["error"])) {
            Response::json($resultado, 400);
            return;
        }

        Response::json([
            "mensaje" => "Pedido realizado",
            "id_pedido" => $resultado["id_pedido"],
            "peso_total" => $resultado["peso_total"],
            "subtotal" => $resultado["subtotal"],
            "descuento" => $resultado["descuento"],
            "total" => $resultado["total"]
        ], 201);
    }

    public function historial($usuario) {
        Response::json($this->modelo->historial($usuario["id"]), 200);
    }
    // GET /compras/todas (solo admin; el control de rol lo hace Routes.php)
public function todas() {
 Response::json($this->modelo->todas(), 200);
}

    public function eliminar($idPedido) {
        if (!filter_var($idPedido, FILTER_VALIDATE_INT) || (int)$idPedido < 1) {
            Response::json(["error" => "El ID del pedido debe ser un entero positivo"], 400);
            return;
        }

        if (!$this->modelo->eliminarPedido((int)$idPedido)) {
            Response::json(["error" => "Pedido no encontrado"], 404);
            return;
        }

        Response::json(["mensaje" => "Pedido eliminado"], 200);
    }

}

?>