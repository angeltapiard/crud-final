<?php
/**
 * CRUD Completo (Create, Read, Update, Delete) con PHP, PDO y Bootstrap 5
 * Autor: Gemini
 *
 * Configuración de la base de datos (MariaDB/MySQL)
 * Ajustada a los parámetros proporcionados por el usuario.
 */

// 1. Configuración de la Conexión
$host = '127.0.0.1';
$port = '3308';
$db = 'crud';
$user = 'root';
$pass = ''; // Asume contraseña vacía si usas 'root' por defecto
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = null;
try {
     $pdo = new PDO($dsn, $user, $pass, $options);
     
     // 2. Creación inicial de la tabla si no existe
     $pdo->exec("
        CREATE TABLE IF NOT EXISTS contacts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            address VARCHAR(255)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

} catch (\PDOException $e) {
     // En un entorno de producción, nunca muestres el error directamente
     die("Error de conexión a la base de datos: " . $e->getMessage());
}

// 3. Manejo de Operaciones CRUD (POST requests)
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Sanitize input
    $id      = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $name    = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $phone   = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING);

    try {
        if ($action === 'create') {
            $sql = "INSERT INTO contacts (name, phone, address) VALUES (?, ?, ?)";
            $pdo->prepare($sql)->execute([$name, $phone, $address]);
            $message = 'Contacto creado exitosamente.';
        } elseif ($action === 'update' && $id) {
            $sql = "UPDATE contacts SET name = ?, phone = ?, address = ? WHERE id = ?";
            $pdo->prepare($sql)->execute([$name, $phone, $address, $id]);
            $message = 'Contacto actualizado exitosamente.';
        } elseif ($action === 'delete' && $id) {
            $sql = "DELETE FROM contacts WHERE id = ?";
            $pdo->prepare($sql)->execute([$id]);
            $message = 'Contacto eliminado exitosamente.';
        } else {
             $error = 'Acción o datos inválidos.';
        }
        
        // Redirigir para evitar el reenvío del formulario
        if (empty($error)) {
             header("Location: crud.php?msg=" . urlencode($message));
             exit();
        }

    } catch (PDOException $e) {
        $error = 'Error en la operación: ' . $e->getMessage();
    }
}

// 4. Operación de Lectura (SELECT)
$contacts = [];
try {
    $stmt = $pdo->query('SELECT * FROM contacts ORDER BY id DESC');
    $contacts = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Error al cargar los datos: ' . $e->getMessage();
}


// Manejar mensajes de la URL después de la redirección
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD de Contactos - PHP & Bootstrap</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .container {
            padding-top: 30px;
            padding-bottom: 30px;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .action-btn {
            margin: 0 2px;
            padding: .375rem .5rem; /* Ajuste para que los botones sean cómodos */
        }
        .table>:not(caption)>*>* {
             padding: 0.75rem 0.5rem; /* Reducir padding en la tabla */
        }
    </style>
</head>
<body>

<div class="container">
    <h1 class="mb-4 text-center text-primary">Gestión de Contactos (CRUD)</h1>
    <hr>

    <!-- 5. Alertas de Mensajes -->
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- 6. Botón de Creación -->
    <button type="button" class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#createModal">
        <i class="bi bi-person-plus-fill me-2"></i> Nuevo Contacto
    </button>

    <!-- 7. Tabla de Registros (READ) -->
    <div class="table-responsive shadow-sm rounded-3">
        <table class="table table-hover table-striped align-middle bg-white">
            <thead class="table-dark">
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">NOMBRE</th>
                    <th scope="col">TELÉFONO</th>
                    <th scope="col">CORREO</th>
                    <th scope="col" class="text-center">ACCIÓN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contacts)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No hay contactos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($contact['id']); ?></td>
                            <td><?php echo htmlspecialchars($contact['name']); ?></td>
                            <td><?php echo htmlspecialchars($contact['phone']); ?></td>
                            <td><?php echo htmlspecialchars($contact['address']); ?></td>
                            <td class="text-center">
                                <!-- Botón Editar -->
                                <button type="button" class="btn btn-warning btn-sm action-btn edit-btn"
                                    data-bs-toggle="modal" data-bs-target="#editModal"
                                    data-id="<?php echo htmlspecialchars($contact['id']); ?>"
                                    data-name="<?php echo htmlspecialchars($contact['name']); ?>"
                                    data-phone="<?php echo htmlspecialchars($contact['phone']); ?>"
                                    data-address="<?php echo htmlspecialchars($contact['address']); ?>">
                                    <i class="bi bi-pencil-square"></i> <!-- Icono Editar -->
                                </button>
                                <!-- Botón Eliminar -->
                                <button type="button" class="btn btn-danger btn-sm action-btn delete-btn"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                    data-id="<?php echo htmlspecialchars($contact['id']); ?>"
                                    data-name="<?php echo htmlspecialchars($contact['name']); ?>">
                                    <i class="bi bi-trash-fill"></i> <!-- Icono Eliminar -->
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL DE CREAR (CREATE) -->
<!-- ============================================== -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="createModalLabel"><i class="bi bi-plus-circle-fill me-2"></i> Crear Nuevo Contacto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="crud.php">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_name" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="create_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="create_phone" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="create_phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="create_address" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="create_address" name="address">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-2"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL DE EDITAR (UPDATE) -->
<!-- ============================================== -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i> Editar Contacto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="crud.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id"> <!-- Campo oculto para el ID -->
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="edit_phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="edit_address" name="address">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning text-dark"><i class="bi bi-arrow-repeat me-2"></i> Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL DE ELIMINAR (DELETE) -->
<!-- ============================================== -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel"><i class="bi bi-trash-fill me-2"></i> Eliminar Contacto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="crud.php">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id"> <!-- Campo oculto para el ID -->
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar el contacto: <strong><span id="delete_name"></span></strong>?</p>
                    <div class="alert alert-danger" role="alert">
                        Esta acción es irreversible.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle-fill me-2"></i> Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Bootstrap JS Bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery (necesario para la manipulación simple del DOM) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
    $(document).ready(function() {
        
        // ==============================================
        // Lógica para el Modal de EDICIÓN
        // ==============================================
        $('.edit-btn').on('click', function() {
            var id = $(this).data('id');
            var name = $(this).data('name');
            var phone = $(this).data('phone');
            var address = $(this).data('address');

            // Llenar el formulario del modal de edición
            $('#edit_id').val(id);
            $('#edit_name').val(name);
            $('#edit_phone').val(phone);
            $('#edit_address').val(address);
        });

        // ==============================================
        // Lógica para el Modal de ELIMINACIÓN
        // ==============================================
        $('.delete-btn').on('click', function() {
            var id = $(this).data('id');
            var name = $(this).data('name');

            // Llenar el formulario del modal de eliminación
            $('#delete_id').val(id);
            $('#delete_name').text(name); // Mostrar el nombre del contacto
        });

        // Ocultar mensajes de alerta después de 5 segundos
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    });
</script>

</body>
</html>
