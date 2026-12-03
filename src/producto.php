<?php
require_once 'conexion.php';

$idProducto = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$prod = null;

if ($idProducto > 0) {
    $stmt = $conn->prepare("SELECT id_producto, nombre, descripcion, fotos, precio, cantidad_almacen, fabricante, origen FROM productos WHERE id_producto = ?");
    $stmt->bind_param("i", $idProducto);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$sugeridos = [];
if ($prod) {
    $stmtSug = $conn->prepare("SELECT id_producto, nombre, precio, cantidad_almacen, fabricante, fotos FROM productos WHERE id_producto != ? ORDER BY id_producto DESC LIMIT 4");
    $stmtSug->bind_param("i", $idProducto);
    $stmtSug->execute();
    $sugeridos = $stmtSug->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtSug->close();
}

include 'navbar.php';
?>

<main class="container py-5">
    <div class="mb-4">
        <a href="catalogo.php" class="btn btn-outline-info btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Volver al Catálogo
        </a>
    </div>

    <?php if ($prod): ?>
        <?php
        $stock = (int)$prod['cantidad_almacen'];
        $badgeStock = $stock === 0 ? 'bg-danger' : ($stock <= 5 ? 'bg-warning text-dark' : 'bg-success');
        $textoStock = $stock === 0 ? 'Agotado' : "Disponible ($stock en almacén)";
        ?>
        <div class="card bg-black text-light border border-info border-opacity-50 shadow-lg mb-5">
            <div class="row g-0 align-items-center">
                <div class="col-md-5 p-4">
                    <div class="ratio ratio-1x1 bg-dark border border-secondary rounded d-flex align-items-center justify-content-center">
                        <?php if (!empty($prod['fotos'])): ?>
                            <img src="<?= htmlspecialchars($prod['fotos']) ?>" class="img-fluid object-fit-contain p-3" alt="<?= htmlspecialchars($prod['nombre']) ?>">
                        <?php else: ?>
                            <i class="bi bi-image text-secondary display-1"></i>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-info text-dark fw-bold"><?= htmlspecialchars($prod['fabricante']) ?></span>
                            <span class="badge bg-secondary">Origen: <?= htmlspecialchars($prod['origen']) ?></span>
                            <span class="badge <?= $badgeStock ?>"><?= $textoStock ?></span>
                        </div>

                        <h1 class="h2 fw-bold text-info mb-3"><?= htmlspecialchars($prod['nombre']) ?></h1>

                        <div class="fs-2 fw-bold text-light mb-4">
                            $<?= number_format($prod['precio'], 2) ?> <span class="fs-6 text-secondary fw-normal">MXN</span>
                        </div>

                        <h6 class="text-uppercase text-secondary fw-bold small mb-2">Descripción</h6>
                        <p class="text-light mb-4 lh-base">
                            <?= nl2br(htmlspecialchars($prod['descripcion'])) ?>
                        </p>

                        <hr class="border-secondary my-4">

                        <div class="d-grid gap-2 d-sm-flex">
                            <?php if ($stock > 0): ?>
                                <a href="carrito.php?agregar=<?= (int)$prod['id_producto'] ?>" class="btn btn-info text-dark fw-bold btn-lg px-4">
                                    <i class="bi bi-cart-plus me-2"></i>Agregar al Carrito
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary btn-lg px-4" disabled>
                                    <i class="bi bi-x-circle me-2"></i>Producto Agotado
                                </button>
                            <?php endif; ?>
                            <a href="catalogo.php" class="btn btn-outline-light btn-lg px-4">Seguir Explorando</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($sugeridos)): ?>
            <h4 class="fw-bold text-info mb-3">Otros productos del catálogo</h4>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                <?php foreach ($sugeridos as $sug): ?>
                    <div class="col">
                        <div class="card h-100 bg-dark text-light border border-secondary shadow-sm">
                            <a href="producto.php?id=<?= (int)$sug['id_producto'] ?>" class="text-decoration-none">
                                <div class="ratio ratio-4x3 bg-black d-flex align-items-center justify-content-center">
                                    <?php if (!empty($sug['fotos'])): ?>
                                        <img src="<?= htmlspecialchars($sug['fotos']) ?>" loading="lazy" class="card-img-top object-fit-contain p-2" alt="<?= htmlspecialchars($sug['nombre']) ?>">
                                    <?php else: ?>
                                        <i class="bi bi-image text-secondary fs-2"></i>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-secondary mb-2 align-self-start"><?= htmlspecialchars($sug['fabricante']) ?></span>
                                <h6 class="card-title fw-bold text-truncate">
                                    <a href="producto.php?id=<?= (int)$sug['id_producto'] ?>" class="text-info text-decoration-none">
                                        <?= htmlspecialchars($sug['nombre']) ?>
                                    </a>
                                </h6>
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top border-secondary">
                                    <span class="fw-bold text-light">$<?= number_format($sug['precio'], 2) ?></span>
                                    <a href="producto.php?id=<?= (int)$sug['id_producto'] ?>" class="btn btn-outline-info btn-sm">Ver</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-dark text-center border border-info text-info py-5" role="alert">
            <i class="bi bi-exclamation-circle fs-1 mb-3 d-block"></i>
            <h4 class="fw-bold">Producto no encontrado</h4>
            <p class="text-secondary mb-3">El artículo que buscas no existe o fue retirado del catálogo.</p>
            <a href="catalogo.php" class="btn btn-info text-dark fw-bold">Ir al Catálogo</a>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>