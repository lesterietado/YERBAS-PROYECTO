<?php

require_once __DIR__ . "/../models/Carrito.php";
require_once __DIR__ . "/../models/Producto.php";
require_once __DIR__ . "/../utils/Response.php";

class CarritoController {

    private $modelo;
    private $productoModelo;

    public function __construct() {
        $this->modelo = new Carrito();
        $this->productoModelo = new Producto();
    }

    public function ver($usuario) {
        Response::json($this->modelo->listar($usuario["id"]), 200);
    }

    public function agregar($usuario, $datos) {
        if (
            !isset($datos["id_producto"], $datos["cantidad"]) ||
            !filter_var($datos["id_producto"], FILTER_VALIDATE_INT) ||
            (int)$datos["id_producto"] < 1 ||
            !filter_var($datos["cantidad"], FILTER_VALIDATE_INT) ||
            (int)$datos["cantidad"] < 1
        ) {
            Response::json(["error" => "id_producto y cantidad deben ser enteros positivos"], 400);
            return;
        }

        $producto = $this->productoModelo->getById((int)$datos["id_producto"]);

        if (!$producto) {
            Response::json(["error" => "Producto no encontrado"], 404);
            return;
        }

        $this->modelo->agregarProducto(
            $usuario["id"],
            (int)$datos["id_producto"],
            (int)$datos["cantidad"]
        );

        Response::json(["mensaje" => "Producto agregado al carrito"], 201);
    }

    public function actualizar($usuario, $idProducto, $datos) {
        if (
            !filter_var($idProducto, FILTER_VALIDATE_INT) ||
            (int)$idProducto < 1 ||
            !isset($datos["cantidad"]) ||
            !filter_var($datos["cantidad"], FILTER_VALIDATE_INT) ||
            (int)$datos["cantidad"] < 1
        ) {
            Response::json(["error" => "El producto y la cantidad deben ser enteros positivos"], 400);
            return;
        }

        $this->modelo->actualizarCantidad(
            $usuario["id"],
            (int)$idProducto,
            (int)$datos["cantidad"]
        );

        Response::json(["mensaje" => "Cantidad actualizada"], 200);
    }

    public function eliminar($usuario, $idProducto) {
        if (!filter_var($idProducto, FILTER_VALIDATE_INT) || (int)$idProducto < 1) {
            Response::json(["error" => "El ID del producto debe ser un entero positivo"], 400);
            return;
        }
        $this->modelo->eliminarProducto($usuario["id"], (int)$idProducto);

        Response::json(["mensaje" => "Producto eliminado del carrito"], 200);
    }

    public function vaciar($usuario) {
        $this->modelo->vaciar($usuario["id"]);

        Response::json(["mensaje" => "Carrito vaciado"], 200);
    }
}

?>