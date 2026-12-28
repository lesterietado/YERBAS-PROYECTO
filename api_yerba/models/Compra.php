<?php

require_once __DIR__ . "/../core/Model.php";

class Compra extends Model
{
    public function finalizar($idUsuario)
    {
        $this->pdo->beginTransaction();

        try {
            $sql = "SELECT c.id, c.id_producto, c.cantidad, p.nombre,
                           p.precio, p.peso, p.stock
                    FROM carrito c
                    JOIN productos p ON p.id = c.id_producto
                    WHERE c.id_usuario = :id_usuario
                    FOR UPDATE";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(["id_usuario" => $idUsuario]);
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$productos) {
                $this->pdo->rollBack();
                return ["error" => "El carrito está vacío"];
            }

            $subtotal = 0;
            $pesoTotal = 0;
            foreach ($productos as $producto) {
                if ((int)$producto["stock"] < (int)$producto["cantidad"]) {
                    $this->pdo->rollBack();
                    return [
                        "error" => "Stock insuficiente para el producto " . $producto["nombre"]
                    ];
                }
                $subtotal += (float)$producto["precio"] * (int)$producto["cantidad"];
                $pesoTotal += (float)$producto["peso"] * (int)$producto["cantidad"];
            }
            $subtotal = round($subtotal, 2);
            $descuento = $pesoTotal >= 3 ? round($subtotal * 0.10, 2) : 0;
            $total = round($subtotal - $descuento, 2);

            $sql = "INSERT INTO pedidos (id_usuario, fecha_pedido, total)
                    VALUES (:id_usuario, CURDATE(), :total)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                "id_usuario" => $idUsuario,
                "total" => $total
            ]);
            $idPedido = (int)$this->pdo->lastInsertId();

            $stmtDetalle = $this->pdo->prepare(
                "INSERT INTO detalle_pedido
                 (id_pedido, id_producto, id_usuario, cantidad, nombre_producto, precio_unitario)
                 VALUES (:id_pedido, :id_producto, :id_usuario, :cantidad, :nombre_producto, :precio_unitario)"
            );
            $stmtStock = $this->pdo->prepare(
                "UPDATE productos SET stock = stock - :cantidad_resta
                 WHERE id = :id_producto AND stock >= :stock_disponible"
            );

            foreach ($productos as $producto) {
                $stmtDetalle->execute([
                    "id_pedido" => $idPedido,
                    "id_producto" => $producto["id_producto"],
                    "id_usuario" => $idUsuario,
                    "cantidad" => $producto["cantidad"],
                    "nombre_producto" => $producto["nombre"],
                    "precio_unitario" => $producto["precio"]
                ]);
                $stmtStock->execute([
                    "cantidad_resta" => $producto["cantidad"],
                    "id_producto" => $producto["id_producto"],
                    "stock_disponible" => $producto["cantidad"]
                ]);

                if ($stmtStock->rowCount() !== 1) {
                    $this->pdo->rollBack();
                    return [
                        "error" => "No hay stock suficiente para el producto " . $producto["nombre"]
                    ];
                }
            }

            $sql = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(["id_usuario" => $idUsuario]);

            $this->pdo->commit();
            return [
                "id_pedido" => $idPedido,
                "peso_total" => $pesoTotal,
                "subtotal" => $subtotal,
                "descuento" => $descuento,
                "total" => $total
            ];
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function historial($idUsuario)
    {
        $sql = "SELECT id, id_usuario, fecha_pedido, total
                FROM pedidos
                WHERE id_usuario = :id_usuario
                ORDER BY fecha_pedido DESC, id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["id_usuario" => $idUsuario]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function detalle($idPedido)
    {
        $sql = "SELECT dp.id, dp.id_pedido, dp.id_producto, dp.id_usuario,
                       dp.cantidad, dp.nombre_producto, p.precio AS precio_actual,
                       (p.precio * dp.cantidad) AS subtotal_actual
                FROM detalle_pedido dp
                LEFT JOIN productos p ON p.id = dp.id_producto
                WHERE dp.id_pedido = :id_pedido";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["id_pedido" => $idPedido]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($idPedido)
    {
        $sql = "SELECT id, id_usuario, fecha_pedido, total
                FROM pedidos
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["id" => $idPedido]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function eliminarPedido($idPedido)
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT id FROM pedidos WHERE id = :id FOR UPDATE"
            );
            $stmt->execute(["id" => $idPedido]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->pdo->rollBack();
                return false;
            }

            $stmt = $this->pdo->prepare(
                "DELETE FROM detalle_pedido WHERE id_pedido = :id_pedido"
            );
            $stmt->execute(["id_pedido" => $idPedido]);

            $stmt = $this->pdo->prepare(
                "DELETE FROM pedidos WHERE id = :id"
            );
            $stmt->execute(["id" => $idPedido]);
            $eliminado = $stmt->rowCount() === 1;

            $this->pdo->commit();
            return $eliminado;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function todas()
    {
        $sql = "SELECT p.id, p.id_usuario, p.fecha_pedido, p.total,
                       u.nombre, u.apellido, u.email
                FROM pedidos p
                INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
                ORDER BY p.fecha_pedido DESC, p.id DESC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
