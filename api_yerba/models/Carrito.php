<?php

require_once __DIR__ . "/../core/Model.php";

class Carrito extends Model
{
    public function listar($idUsuario)
    {
        $sql = "SELECT c.id, c.id_producto, p.nombre, p.imagen, p.precio, p.peso,
                       c.cantidad, (p.precio * c.cantidad) AS subtotal
                FROM carrito c
                JOIN productos p ON p.id = c.id_producto
                WHERE c.id_usuario = :id_usuario
                ORDER BY c.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["id_usuario" => $idUsuario]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function agregarProducto($idUsuario, $idProducto, $cantidad)
    {
        $sql = "SELECT id, cantidad
                FROM carrito
                WHERE id_usuario = :id_usuario
                  AND id_producto = :id_producto";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "id_usuario" => $idUsuario,
            "id_producto" => $idProducto
        ]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existente) {
            $sql = "UPDATE carrito
                    SET cantidad = cantidad + :cantidad
                    WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);

            return $stmt->execute([
                "cantidad" => $cantidad,
                "id" => $existente["id"]
            ]);
        }

        $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad)
                VALUES (:id_usuario, :id_producto, :cantidad)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            "id_usuario" => $idUsuario,
            "id_producto" => $idProducto,
            "cantidad" => $cantidad
        ]);
    }

    public function actualizarCantidad($idUsuario, $idProducto, $cantidad)
    {
        $sql = "UPDATE carrito
                SET cantidad = :cantidad
                WHERE id_usuario = :id_usuario
                  AND id_producto = :id_producto";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            "cantidad" => $cantidad,
            "id_usuario" => $idUsuario,
            "id_producto" => $idProducto
        ]);
    }

    public function eliminarProducto($idUsuario, $idProducto)
    {
        $sql = "DELETE FROM carrito
                WHERE id_usuario = :id_usuario
                  AND id_producto = :id_producto";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            "id_usuario" => $idUsuario,
            "id_producto" => $idProducto
        ]);
    }

    public function vaciar($idUsuario)
    {
        $sql = "DELETE FROM carrito
                WHERE id_usuario = :id_usuario";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(["id_usuario" => $idUsuario]);
    }
}
?>
