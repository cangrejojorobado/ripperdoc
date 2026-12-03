<?php
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = (int)$_SESSION['id_usuario'];

if (isset($_GET['agregar'])) {
    $idProducto = (int)$_GET['agregar'];

    $stmtProd = $conn->prepare("SELECT nombre, cantidad_almacen FROM productos WHERE id_producto = ?");
    $stmtProd->bind_param("i", $idProducto);
    $stmtProd->execute();
    $producto = $stmtProd->get_result()->fetch_assoc();
    $stmtProd->close();

    if (!$producto) {
        $_SESSION['flash_msg']  = "El producto seleccionado no existe.";
        $_SESSION['flash_tipo'] = "danger";
    } elseif ($producto['cantidad_almacen'] <= 0) {
        $_SESSION['flash_msg']  = "El producto \"" . $producto['nombre'] . "\" está agotado.";
        $_SESSION['flash_tipo'] = "warning";
    } else {
        $stmtCheck = $conn->prepare("SELECT id_carrito, cantidad FROM carrito_compras WHERE id_usuario = ? AND id_producto = ?");
        $stmtCheck->bind_param("ii", $idUsuario, $idProducto);
        $stmtCheck->execute();
        $existente = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if ($existente) {
            $nuevaCantidad = $existente['cantidad'] + 1;
            if ($nuevaCantidad > $producto['cantidad_almacen']) {
                $_SESSION['flash_msg']  = "No hay suficiente stock para agregar más unidades de \"" . $producto['nombre'] . "\" (máximo disponible: " . $producto['cantidad_almacen'] . ").";
                $_SESSION['flash_tipo'] = "warning";
            } else {
                $stmtUpd = $conn->prepare("UPDATE carrito_compras SET cantidad = ? WHERE id_carrito = ? AND id_usuario = ?");
                $stmtUpd->bind_param("iii", $nuevaCantidad, $existente['id_carrito'], $idUsuario);
                $stmtUpd->execute();
                $stmtUpd->close();

                $_SESSION['flash_msg']  = "Se agregó una unidad más de \"" . $producto['nombre'] . "\" al carrito.";
                $_SESSION['flash_tipo'] = "success";
            }
        } else {
            $stmtIns = $conn->prepare("INSERT INTO carrito_compras (id_usuario, id_producto, cantidad) VALUES (?, ?, 1)");
            $stmtIns->bind_param("ii", $idUsuario, $idProducto);
            $stmtIns->execute();
            $stmtIns->close();

            $_SESSION['flash_msg']  = "\"" . $producto['nombre'] . "\" se agregó a tu carrito.";
            $_SESSION['flash_tipo'] = "success";
        }
    }

    header("Location: carrito.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'actualizar') {
        $idCarrito     = (int)($_POST['id_carrito'] ?? 0);
        $nuevaCantidad = (int)($_POST['cantidad'] ?? 0);

        if ($nuevaCantidad <= 0) {
            $stmtDel = $conn->prepare("DELETE FROM carrito_compras WHERE id_carrito = ? AND id_usuario = ?");
            $stmtDel->bind_param("ii", $idCarrito, $idUsuario);
            $stmtDel->execute();
            $stmtDel->close();

            $_SESSION['flash_msg']  = "Producto eliminado del carrito.";
            $_SESSION['flash_tipo'] = "info";
        } else {
            $stmtStock = $conn->prepare(
                "SELECT p.nombre, p.cantidad_almacen
                 FROM carrito_compras c
                 INNER JOIN productos p ON c.id_producto = p.id_producto
                 WHERE c.id_carrito = ? AND c.id_usuario = ?"
            );
            $stmtStock->bind_param("ii", $idCarrito, $idUsuario);
            $stmtStock->execute();
            $infoProd = $stmtStock->get_result()->fetch_assoc();
            $stmtStock->close();

            if ($infoProd) {
                if ($nuevaCantidad > $infoProd['cantidad_almacen']) {
                    $_SESSION['flash_msg']  = "Solo hay " . $infoProd['cantidad_almacen'] . " unidades disponibles de \"" . $infoProd['nombre'] . "\".";
                    $_SESSION['flash_tipo'] = "warning";
                } else {
                    $stmtUpd = $conn->prepare("UPDATE carrito_compras SET cantidad = ? WHERE id_carrito = ? AND id_usuario = ?");
                    $stmtUpd->bind_param("iii", $nuevaCantidad, $idCarrito, $idUsuario);
                    $stmtUpd->execute();
                    $stmtUpd->close();

                    $_SESSION['flash_msg']  = "Cantidad actualizada correctamente.";
                    $_SESSION['flash_tipo'] = "success";
                }
            }
        }

        header("Location: carrito.php");
        exit;
    }

    if ($accion === 'eliminar') {
        $idCarrito = (int)($_POST['id_carrito'] ?? 0);

        $stmtDel = $conn->prepare("DELETE FROM carrito_compras WHERE id_carrito = ? AND id_usuario = ?");
        $stmtDel->bind_param("ii", $idCarrito, $idUsuario);
        $stmtDel->execute();
        $stmtDel->close();

        $_SESSION['flash_msg']  = "Artículo eliminado del carrito.";
        $_SESSION['flash_tipo'] = "info";

        header("Location: carrito.php");
        exit;
    }

    if ($accion === 'finalizar') {
        $conn->begin_transaction();

        try {
            $stmtItems = $conn->prepare(
                "SELECT c.id_producto, c.cantidad, p.nombre, p.cantidad_almacen
                 FROM carrito_compras c
                 INNER JOIN productos p ON c.id_producto = p.id_producto
                 WHERE c.id_usuario = ?
                 FOR UPDATE"
            );
            $stmtItems->bind_param("i", $idUsuario);
            $stmtItems->execute();
            $itemsCompra = $stmtItems->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItems->close();

            if (empty($itemsCompra)) {
                throw new Exception("Tu carrito está vacío.");
            }

            foreach ($itemsCompra as $item) {
                if ($item['cantidad'] > $item['cantidad_almacen']) {
                    throw new Exception(
                        "Stock insuficiente para \"" . $item['nombre'] . "\" (disponible: " . $item['cantidad_almacen'] . ")."
                    );
                }
            }

            $stmtHistorial = $conn->prepare(
                "INSERT INTO historial_compras (id_usuario, id_producto, cantidad) VALUES (?, ?, ?)"
            );
            $stmtInventario = $conn->prepare(
                "UPDATE productos SET cantidad_almacen = cantidad_almacen - ? WHERE id_producto = ?"
            );

            foreach ($itemsCompra as $item) {
                $idProd = (int)$item['id_producto'];
                $cant   = (int)$item['cantidad'];

                $stmtHistorial->bind_param("iii", $idUsuario, $idProd, $cant);
                if (!$stmtHistorial->execute()) {
                    throw new Exception("Error al registrar el historial de compras.");
                }

                $stmtInventario->bind_param("ii", $cant, $idProd);
                if (!$stmtInventario->execute()) {
                    throw new Exception("Error al actualizar el inventario.");
                }
            }

            $stmtHistorial->close();
            $stmtInventario->close();

            $stmtVaciar = $conn->prepare("DELETE FROM carrito_compras WHERE id_usuario = ?");
            $stmtVaciar->bind_param("i", $idUsuario);
            if (!$stmtVaciar->execute()) {
                throw new Exception("Error al vaciar el carrito.");
            }
            $stmtVaciar->close();

            $conn->commit();

            $_SESSION['flash_msg']  = "¡Compra completada con éxito! Se registró en tu historial, se actualizó el inventario y tu carrito quedó vacío.";
            $_SESSION['flash_tipo'] = "success";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['flash_msg']  = "No se pudo completar la compra: " . $e->getMessage();
            $_SESSION['flash_tipo'] = "danger";
        }

        header("Location: carrito.php");
        exit;
    }
}

$stmtLista = $conn->prepare(
    "SELECT c.id_carrito, c.id_producto, c.cantidad,
            p.nombre, p.precio, p.cantidad_almacen, p.fabricante, p.fotos
     FROM carrito_compras c
     INNER JOIN productos p ON c.id_producto = p.id_producto
     WHERE c.id_usuario = ?
     ORDER BY c.id_carrito DESC"
);
$stmtLista->bind_param("i", $idUsuario);
$stmtLista->execute();
$itemsCarrito = $stmtLista->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtLista->close();

$subtotal       = 0;
$totalArticulos = 0;
foreach ($itemsCarrito as $item) {
    $subtotal       += $item['precio'] * $item['cantidad'];
    $totalArticulos += $item['cantidad'];
}

$mensaje    = $_SESSION['flash_msg'] ?? "";
$tipoAlerta = $_SESSION['flash_tipo'] ?? "info";
unset($_SESSION['flash_msg'], $_SESSION['flash_tipo']);

include 'navbar.php';
?>

<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2 class="fw-bold text-info mb-0">
            <i class="bi bi-cart3 me-2"></i>Carrito de Compras
        </h2>
        <span class="badge bg-black border border-info text-info fs-6">
            <?= $totalArticulos ?> artículo(s)
        </span>
    </div>

   <?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?= htmlspecialchars($tipoAlerta ?? 'info') ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars((string)$mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card bg-black text-light border border-info border-opacity-50 shadow">
                <div class="card-header bg-dark border-bottom border-info border-opacity-50 py-3">
                    <h5 class="mb-0 fw-bold text-info">Artículos Seleccionados</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($itemsCarrito)): ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-info border-secondary">
                                        <th>Producto</th>
                                        <th>Precio</th>
                                        <th>Cantidad</th>
                                        <th>Subtotal</th>
                                        <th class="text-end">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itemsCarrito as $item): ?>
                                        <tr class="border-secondary">
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="bg-dark border border-secondary rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 60px; height: 60px;">
                                                        <?php if (!empty($item['fotos'])): ?>
                                                            <img src="<?= htmlspecialchars($item['fotos']) ?>" class="img-fluid rounded p-1" style="max-height: 56px;" alt="<?= htmlspecialchars($item['nombre']) ?>">
                                                        <?php else: ?>
                                                            <i class="bi bi-image text-secondary fs-4"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-light"><?= htmlspecialchars($item['nombre']) ?></div>
                                                        <small class="text-secondary d-block"><?= htmlspecialchars($item['fabricante']) ?></small>
                                                        <small class="text-info">Stock disponible: <?= (int)$item['cantidad_almacen'] ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-nowrap">$<?= number_format($item['precio'], 2) ?></td>
                                            <td>
                                                <form action="carrito.php" method="POST" class="d-flex align-items-center gap-2">
                                                    <input type="hidden" name="accion" value="actualizar">
                                                    <input type="hidden" name="id_carrito" value="<?= (int)$item['id_carrito'] ?>">
                                                    <input type="number" name="cantidad" value="<?= (int)$item['cantidad'] ?>" min="1" max="<?= (int)$item['cantidad_almacen'] ?>" class="form-control form-control-sm bg-dark text-light border-secondary text-center" style="width: 70px;" required>
                                                    <button type="submit" class="btn btn-outline-info btn-sm" title="Actualizar cantidad">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="fw-bold text-info text-nowrap">
                                                $<?= number_format($item['precio'] * $item['cantidad'], 2) ?>
                                            </td>
                                            <td class="text-end">
                                                <form action="carrito.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id_carrito" value="<?= (int)$item['id_carrito'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar del carrito">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-cart-x text-secondary display-4 d-block mb-3"></i>
                            <h5 class="fw-bold text-info">Tu carrito está vacío</h5>
                            <p class="text-secondary mb-4">Agrega productos TCG desde el catálogo para comenzar tu pedido.</p>
                            <a href="catalogo.php" class="btn btn-info text-dark fw-bold">
                                <i class="bi bi-box-seam me-1"></i>Explorar Catálogo
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card bg-black text-light border border-info border-opacity-50 shadow">
                <div class="card-header bg-dark border-bottom border-info border-opacity-50 py-3">
                    <h5 class="mb-0 fw-bold text-info">Resumen de Compra</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Artículos:</span>
                        <span class="fw-semibold"><?= $totalArticulos ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">Subtotal:</span>
                        <span class="fw-semibold">$<?= number_format($subtotal, 2) ?> MXN</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-secondary">Envío:</span>
                        <span class="text-success fw-semibold">Gratis</span>
                    </div>
                    <hr class="border-secondary">
                    <div class="d-flex justify-content-between mb-4">
                        <span class="fs-5 fw-bold">Total:</span>
                        <span class="fs-5 fw-bold text-info">$<?= number_format($subtotal, 2) ?> MXN</span>
                    </div>

                    <form action="carrito.php" method="POST">
                        <input type="hidden" name="accion" value="finalizar">
                        <button type="submit" class="btn btn-info text-dark fw-bold w-100 btn-lg" <?= empty($itemsCarrito) ? 'disabled' : '' ?>>
                            <i class="bi bi-bag-check-fill me-1"></i>Finalizar Compra
                        </button>
                    </form>
                    <a href="catalogo.php" class="btn btn-outline-secondary text-light w-100 mt-2">Seguir Comprando</a>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>