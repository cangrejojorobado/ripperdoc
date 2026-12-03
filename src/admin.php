<?php
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

function guardarImagenProducto(array $archivo): array {
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $extensionesPermitidas, true)) {
        return ['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG, WEBP o GIF.'];
    }

    $nombreArchivo = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $rutaRelativa  = 'img/' . $nombreArchivo;
    $rutaAbsoluta  = __DIR__ . '/' . $rutaRelativa;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaAbsoluta)) {
        return ['ok' => false, 'error' => 'No se pudo guardar la imagen en src/img/. Revisa los permisos (chmod 777 src/img).'];
    }

    return ['ok' => true, 'ruta' => $rutaRelativa];
}

function descargarImagenDesdeUrl(string $url): array {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return ['ok' => false, 'error' => 'La URL ingresada no tiene un formato válido.'];
    }

    $esquema = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($esquema, ['http', 'https'], true)) {
        return ['ok' => false, 'error' => 'La URL debe comenzar con http:// o https://.'];
    }

    $contenido = false;
    $userAgent = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $datos    = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($datos === false || $httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'error' => 'No se pudo descargar la imagen desde la URL (HTTP ' . $httpCode . ($curlErr ? ": $curlErr" : '') . ').'];
        }
        $contenido = $datos;
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 15,
                'header'  => "User-Agent: {$userAgent}\r\n",
            ],
        ]);
        $contenido = @file_get_contents($url, false, $ctx);
        if ($contenido === false) {
            return ['ok' => false, 'error' => 'No se pudo descargar la imagen desde la URL proporcionada.'];
        }
    }

    if (strlen($contenido) === 0 || strlen($contenido) > 15 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'La imagen descargada está vacía o supera los 15 MB permitidos.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->buffer($contenido);
    $mapaExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($mapaExt[$mime])) {
        return ['ok' => false, 'error' => 'La URL no apunta a una imagen directa (JPG, PNG, WEBP o GIF). Usa "Copiar dirección de la imagen".'];
    }

    $nombreArchivo = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $mapaExt[$mime];
    $rutaRelativa  = 'img/' . $nombreArchivo;
    $rutaAbsoluta  = __DIR__ . '/' . $rutaRelativa;

    if (file_put_contents($rutaAbsoluta, $contenido) === false) {
        return ['ok' => false, 'error' => 'No se pudo escribir la imagen en src/img/. Revisa los permisos (chmod 777 src/img).'];
    }

    return ['ok' => true, 'ruta' => $rutaRelativa];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agregar' || $accion === 'editar') {
        $idProducto       = (int)($_POST['id_producto'] ?? 0);
        $nombre           = trim($_POST['nombre'] ?? '');
        $descripcion      = trim($_POST['descripcion'] ?? '');
        $precio           = (float)($_POST['precio'] ?? 0);
        $cantidad_almacen = (int)($_POST['cantidad_almacen'] ?? 0);
        $fabricante       = trim($_POST['fabricante'] ?? '');
        $origen           = trim($_POST['origen'] ?? '');
        $fotoUrl          = trim($_POST['foto_url'] ?? '');

        if ($nombre === '' || $descripcion === '' || $fabricante === '' || $origen === '' || $precio <= 0 || $cantidad_almacen < 0) {
            $_SESSION['admin_msg']  = "Completa todos los campos con valores válidos (precio mayor a 0 y stock no negativo).";
            $_SESSION['admin_tipo'] = "warning";
        } else {
            $errorFoto = $_FILES['fotos']['error'] ?? UPLOAD_ERR_NO_FILE;
            $hayArchivo = ($errorFoto === UPLOAD_ERR_OK);
            $hayUrl     = ($fotoUrl !== '');
            $resultadoFoto = null;

            if ($hayArchivo) {
                $resultadoFoto = guardarImagenProducto($_FILES['fotos']);
            } elseif ($errorFoto !== UPLOAD_ERR_NO_FILE) {
                $resultadoFoto = ['ok' => false, 'error' => 'Error al subir el archivo (verifica que no supere los 20 MB).'];
            } elseif ($hayUrl) {
                $resultadoFoto = descargarImagenDesdeUrl($fotoUrl);
            }

            if ($accion === 'agregar') {
                if ($resultadoFoto === null) {
                    $_SESSION['admin_msg']  = "Debes subir una imagen desde tu equipo o pegar una URL de imagen.";
                    $_SESSION['admin_tipo'] = "warning";
                } elseif (!$resultadoFoto['ok']) {
                    $_SESSION['admin_msg']  = $resultadoFoto['error'];
                    $_SESSION['admin_tipo'] = "danger";
                } else {
                    $rutaFoto = $resultadoFoto['ruta'];
                    $stmt = $conn->prepare(
                        "INSERT INTO productos (nombre, descripcion, fotos, precio, cantidad_almacen, fabricante, origen)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("sssdiss", $nombre, $descripcion, $rutaFoto, $precio, $cantidad_almacen, $fabricante, $origen);

                    if ($stmt->execute()) {
                        $_SESSION['admin_msg']  = "Producto \"$nombre\" agregado al inventario.";
                        $_SESSION['admin_tipo'] = "success";
                    } else {
                        @unlink(__DIR__ . '/' . $rutaFoto);
                        $_SESSION['admin_msg']  = "Error al guardar el producto: " . $stmt->error;
                        $_SESSION['admin_tipo'] = "danger";
                    }
                    $stmt->close();
                }
            } elseif ($accion === 'editar' && $idProducto > 0) {
                if ($resultadoFoto !== null && !$resultadoFoto['ok']) {
                    $_SESSION['admin_msg']  = $resultadoFoto['error'];
                    $_SESSION['admin_tipo'] = "danger";
                    header("Location: admin.php?editar=" . $idProducto);
                    exit;
                }

                if ($resultadoFoto !== null && $resultadoFoto['ok']) {
                    $stmtOld = $conn->prepare("SELECT fotos FROM productos WHERE id_producto = ?");
                    $stmtOld->bind_param("i", $idProducto);
                    $stmtOld->execute();
                    $fotoAnterior = $stmtOld->get_result()->fetch_assoc()['fotos'] ?? '';
                    $stmtOld->close();

                    $rutaFoto = $resultadoFoto['ruta'];
                    $stmt = $conn->prepare(
                        "UPDATE productos
                         SET nombre = ?, descripcion = ?, fotos = ?, precio = ?, cantidad_almacen = ?, fabricante = ?, origen = ?
                         WHERE id_producto = ?"
                    );
                    $stmt->bind_param("sssdissi", $nombre, $descripcion, $rutaFoto, $precio, $cantidad_almacen, $fabricante, $origen, $idProducto);

                    if ($stmt->execute()) {
                        if ($fotoAnterior !== '' && file_exists(__DIR__ . '/' . $fotoAnterior)) {
                            @unlink(__DIR__ . '/' . $fotoAnterior);
                        }
                        $_SESSION['admin_msg']  = "Producto #$idProducto actualizado correctamente.";
                        $_SESSION['admin_tipo'] = "success";
                    } else {
                        @unlink(__DIR__ . '/' . $rutaFoto);
                        $_SESSION['admin_msg']  = "Error al actualizar el producto: " . $stmt->error;
                        $_SESSION['admin_tipo'] = "danger";
                    }
                    $stmt->close();
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE productos
                         SET nombre = ?, descripcion = ?, precio = ?, cantidad_almacen = ?, fabricante = ?, origen = ?
                         WHERE id_producto = ?"
                    );
                    $stmt->bind_param("ssdissi", $nombre, $descripcion, $precio, $cantidad_almacen, $fabricante, $origen, $idProducto);

                    if ($stmt->execute()) {
                        $_SESSION['admin_msg']  = "Producto #$idProducto actualizado correctamente.";
                        $_SESSION['admin_tipo'] = "success";
                    } else {
                        $_SESSION['admin_msg']  = "Error al actualizar el producto: " . $stmt->error;
                        $_SESSION['admin_tipo'] = "danger";
                    }
                    $stmt->close();
                }
            }
        }

        header("Location: admin.php");
        exit;
    }

    if ($accion === 'eliminar') {
        $idProducto = (int)($_POST['id_producto'] ?? 0);
        if ($idProducto > 0) {
            $stmtOld = $conn->prepare("SELECT fotos FROM productos WHERE id_producto = ?");
            $stmtOld->bind_param("i", $idProducto);
            $stmtOld->execute();
            $fotoAnterior = $stmtOld->get_result()->fetch_assoc()['fotos'] ?? '';
            $stmtOld->close();

            $stmtDel = $conn->prepare("DELETE FROM productos WHERE id_producto = ?");
            $stmtDel->bind_param("i", $idProducto);
            if ($stmtDel->execute()) {
                if ($fotoAnterior !== '' && file_exists(__DIR__ . '/' . $fotoAnterior)) {
                    @unlink(__DIR__ . '/' . $fotoAnterior);
                }
                $_SESSION['admin_msg']  = "Producto #$idProducto eliminado del inventario.";
                $_SESSION['admin_tipo'] = "info";
            } else {
                $_SESSION['admin_msg']  = "No se pudo eliminar el producto: " . $stmtDel->error;
                $_SESSION['admin_tipo'] = "danger";
            }
            $stmtDel->close();
        }
        header("Location: admin.php");
        exit;
    }
}

$productoEditar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int)$_GET['editar'];
    $stmtEdit = $conn->prepare("SELECT * FROM productos WHERE id_producto = ?");
    $stmtEdit->bind_param("i", $idEditar);
    $stmtEdit->execute();
    $productoEditar = $stmtEdit->get_result()->fetch_assoc();
    $stmtEdit->close();
}

$mensaje    = $_SESSION['admin_msg'] ?? "";
$tipoAlerta = $_SESSION['admin_tipo'] ?? "info";
unset($_SESSION['admin_msg'], $_SESSION['admin_tipo']);

$productos = [];
$resProductos = $conn->query("SELECT id_producto, nombre, descripcion, fotos, precio, cantidad_almacen, fabricante, origen FROM productos ORDER BY id_producto DESC");
if ($resProductos) {
    $productos = $resProductos->fetch_all(MYSQLI_ASSOC);
}

$totalProductos  = count($productos);
$unidadesTotales = 0;
$stockBajo       = 0;
foreach ($productos as $p) {
    $unidadesTotales += (int)$p['cantidad_almacen'];
    if ((int)$p['cantidad_almacen'] <= 5) {
        $stockBajo++;
    }
}

$historial = [];
$sqlHistorial = "SELECT h.id_compra, h.cantidad, h.fecha_compra,
                        u.nombre AS nombre_usuario, u.correo,
                        p.nombre AS nombre_producto, p.precio
                 FROM historial_compras h
                 INNER JOIN usuarios u ON h.id_usuario = u.id_usuario
                 INNER JOIN productos p ON h.id_producto = p.id_producto
                 ORDER BY h.id_compra DESC";
$resHistorial = $conn->query($sqlHistorial);
if ($resHistorial) {
    $historial = $resHistorial->fetch_all(MYSQLI_ASSOC);
}

include 'navbar.php';
?>

<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2 class="fw-bold text-info mb-0">
            <i class="bi bi-shield-lock-fill me-2"></i>Panel de Administración
        </h2>
        <span class="badge bg-black border border-info text-info fs-6">
            Administrador: <?= htmlspecialchars($_SESSION['nombre']) ?>
        </span>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-<?= htmlspecialchars($tipoAlerta) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card bg-black text-light border border-info border-opacity-50 h-100">
                <div class="card-body">
                    <small class="text-secondary d-block">Productos Registrados</small>
                    <span class="fs-3 fw-bold text-info"><?= $totalProductos ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-black text-light border border-secondary h-100">
                <div class="card-body">
                    <small class="text-secondary d-block">Unidades en Almacén</small>
                    <span class="fs-3 fw-bold text-light"><?= $unidadesTotales ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-black text-light border border-secondary h-100">
                <div class="card-body">
                    <small class="text-secondary d-block">Compras Registradas</small>
                    <span class="fs-3 fw-bold text-success"><?= count($historial) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card bg-black text-light border border-info border-opacity-50 shadow sticky-lg-top" style="top: 80px;">
                <div class="card-header bg-dark border-bottom border-info border-opacity-50 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-info">
                        <?php if ($productoEditar): ?>
                            <i class="bi bi-pencil-square me-1"></i>Modificar Producto #<?= (int)$productoEditar['id_producto'] ?>
                        <?php else: ?>
                            <i class="bi bi-plus-circle me-1"></i>Agregar Producto TCG
                        <?php endif; ?>
                    </h5>
                    <?php if ($productoEditar): ?>
                        <a href="admin.php" class="btn btn-outline-secondary btn-sm">Cancelar</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form action="admin.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="<?= $productoEditar ? 'editar' : 'agregar' ?>">
                        <?php if ($productoEditar): ?>
                            <input type="hidden" name="id_producto" value="<?= (int)$productoEditar['id_producto'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-light">Nombre del Producto</label>
                            <input type="text" name="nombre" class="form-control form-control-sm bg-dark text-light border-secondary"
                                   value="<?= htmlspecialchars($productoEditar['nombre'] ?? '') ?>"
                                   placeholder="Ej. MTG Play Booster Box" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-light">Precio (MXN)</label>
                                <input type="number" step="0.01" min="0.01" name="precio" class="form-control form-control-sm bg-dark text-light border-secondary"
                                       value="<?= htmlspecialchars($productoEditar['precio'] ?? '') ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-light">Cantidad en Almacén</label>
                                <input type="number" min="0" name="cantidad_almacen" class="form-control form-control-sm bg-dark text-light border-secondary"
                                       value="<?= htmlspecialchars($productoEditar['cantidad_almacen'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-light">Fabricante</label>
                                <input type="text" name="fabricante" class="form-control form-control-sm bg-dark text-light border-secondary"
                                       value="<?= htmlspecialchars($productoEditar['fabricante'] ?? '') ?>"
                                       placeholder="Ej. Wizards of the Coast" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold text-light">Origen</label>
                                <input type="text" name="origen" class="form-control form-control-sm bg-dark text-light border-secondary"
                                       value="<?= htmlspecialchars($productoEditar['origen'] ?? '') ?>"
                                       placeholder="Ej. EE. UU. / Japón" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-light">Descripción</label>
                            <textarea name="descripcion" class="form-control form-control-sm bg-dark text-light border-secondary" rows="3" required><?= htmlspecialchars($productoEditar['descripcion'] ?? '') ?></textarea>
                        </div>

                        <?php if ($productoEditar && !empty($productoEditar['fotos'])): ?>
                            <div class="mb-3 p-2 bg-dark border border-secondary rounded text-center">
                                <img src="<?= htmlspecialchars($productoEditar['fotos']) ?>" class="img-fluid rounded" style="max-height: 90px;" alt="Foto actual">
                                <div class="small text-secondary mt-1">Deja ambos campos vacíos para mantener esta imagen</div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-2">
                            <label class="form-label small fw-semibold text-light">
                                Opción 1: Subir imagen desde tu equipo
                            </label>
                            <input type="file" name="fotos" accept="image/*" class="form-control form-control-sm bg-dark text-light border-secondary">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-info">
                                Opción 2: Pegar URL de la imagen (descarga automática)
                            </label>
                            <input type="url" name="foto_url" class="form-control form-control-sm bg-dark text-light border-secondary"  >
                        </div>

                        <button type="submit" class="btn btn-info text-dark w-100 fw-bold">
                            <i class="bi <?= $productoEditar ? 'bi-check2-circle' : 'bi-save' ?> me-1"></i>
                            <?= $productoEditar ? 'Guardar Cambios' : 'Registrar Producto' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card bg-black text-light border border-info border-opacity-50 shadow mb-4">
                <div class="card-header bg-dark border-bottom border-info border-opacity-50 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-info"><i class="bi bi-boxes me-2"></i>Reporte de Productos en Inventario</h5>
                    <span class="badge bg-info text-dark"><?= $totalProductos ?> artículos</span>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($productos)): ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-info border-secondary">
                                        <th>ID</th>
                                        <th>Producto</th>
                                        <th>Fabricante / Origen</th>
                                        <th>Precio</th>
                                        <th>Stock</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($productos as $prod): ?>
                                        <?php
                                        $stock = (int)$prod['cantidad_almacen'];
                                        $badgeStock = $stock === 0 ? 'bg-danger' : ($stock <= 5 ? 'bg-warning text-dark' : 'bg-success');
                                        ?>
                                        <tr class="border-secondary">
                                            <td class="text-secondary">#<?= (int)$prod['id_producto'] ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="bg-black border border-secondary rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                                                        <?php if (!empty($prod['fotos'])): ?>
                                                            <img src="<?= htmlspecialchars($prod['fotos']) ?>" loading="lazy" class="img-fluid rounded p-1" style="max-height: 44px;" alt="<?= htmlspecialchars($prod['nombre']) ?>">
                                                        <?php else: ?>
                                                            <i class="bi bi-image text-secondary"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold text-light"><?= htmlspecialchars($prod['nombre']) ?></div>
                                                        <small class="text-secondary"><?= htmlspecialchars(mb_strimwidth($prod['descripcion'], 0, 50, '...')) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small text-light"><?= htmlspecialchars($prod['fabricante']) ?></div>
                                                <small class="text-secondary"><?= htmlspecialchars($prod['origen']) ?></small>
                                            </td>
                                            <td class="text-nowrap fw-semibold">$<?= number_format($prod['precio'], 2) ?></td>
                                            <td>
                                                <span class="badge <?= $badgeStock ?>"><?= $stock ?></span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <a href="admin.php?editar=<?= (int)$prod['id_producto'] ?>" class="btn btn-outline-info btn-sm" title="Modificar producto">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="admin.php" method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id_producto" value="<?= (int)$prod['id_producto'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar producto">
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
                        <div class="p-4 text-center text-secondary">
                            Aún no hay productos en el inventario. Usa el formulario de la izquierda para agregar los primeros.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card bg-black text-light border border-info border-opacity-50 shadow">
                <div class="card-header bg-dark border-bottom border-info border-opacity-50 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-info"><i class="bi bi-receipt-cutoff me-2"></i>Historial Global de Compras</h5>
                    <span class="badge bg-secondary"><?= count($historial) ?> movimientos</span>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($historial)): ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-info border-secondary">
                                        <th>#Compra</th>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                        <th>Producto</th>
                                        <th>Cant.</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historial as $compra): ?>
                                        <tr class="border-secondary">
                                            <td class="text-secondary">#<?= (int)$compra['id_compra'] ?></td>
                                            <td class="small text-nowrap"><?= htmlspecialchars($compra['fecha_compra']) ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($compra['nombre_usuario']) ?></div>
                                                <small class="text-secondary"><?= htmlspecialchars($compra['correo']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($compra['nombre_producto']) ?></td>
                                            <td><span class="badge bg-info text-dark"><?= (int)$compra['cantidad'] ?></span></td>
                                            <td class="text-end fw-bold text-info text-nowrap">
                                                $<?= number_format($compra['precio'] * $compra['cantidad'], 2) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-4 text-center text-secondary">
                            Todavía no se han registrado compras de clientes.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>