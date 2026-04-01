<?php
session_start();   // ←←← AGREGÁ ESTA LÍNEA AQUÍ

require 'includes/db.php';

// Si ya hay sesión, pa' fuera (al dashboard, que es lo lógico)
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = trim($_POST['usuario']);
    $contrasena = trim($_POST['password']);

    // Consulta segura
    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE usuario = ? LIMIT 1");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Verifica si la contraseña coincide (Texto plano O Encriptada)
        if ($contrasena === $user['password'] || password_verify($contrasena, $user['password'])) {
            // ¡LOGIN ÉXITOSO!
            $_SESSION['id_usuario'] = $user['id_usuario'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['nombre'] = $user['nombre_completo'];
            $_SESSION['rol'] = $user['rol'];

            header("Location: dashboard.php");   // ← Cambié esto a dashboard.php para que sea consistente
            exit();
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "El usuario no existe.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login | Apex Parts</title>
    <link rel="stylesheet" href="content/css/style.css">


    <style>
        body {
            margin: 0;
            padding: 0;
            background: #121212;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Segoe UI', sans-serif;
            color: white;
        }
        .login-box {
            background: #1e1e1e;
            padding: 40px;
            border-radius: 10px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            border: 1px solid #333;
            text-align: center;
        }
        .logo {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 30px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: white;
            text-decoration: none;
        }
        .logo span { color: #ff5252; }
        
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #aaa;
            font-size: 0.9rem;
        }
        .input-group input {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            border: 1px solid #444;
            color: white;
            border-radius: 5px;
            box-sizing: border-box; /* Para que el padding no rompa el ancho */
            outline: none;
            transition: 0.3s;
        }
        .input-group input:focus {
            border-color: #ff5252;
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: #ff5252;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
        }
        .btn-login:hover {
            background: #ff1f1f;
        }

        .error-msg {
            background: rgba(255, 82, 82, 0.1);
            color: #ff5252;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            border: 1px solid rgba(255, 82, 82, 0.3);
        }

        /* ESTILO PARA EL BOTÓN DE VOLVER */
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            color: #888;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
        }
        .btn-back:hover {
            color: white;
        }
        .btn-back i { margin-right: 5px; }
    </style>
    
</head>
<body>
    <div class="login-container">
        <div class="brand-logo">Apex<span>Parts</span></div>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-error" style="color: red; text-align: center; margin-bottom: 10px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Usuario</label>
                <input type="text" name="usuario" required placeholder="Usuario">
            </div>
            <div class="input-group">
                <label>Contraseña</label>
                <input type="password" name="password" required placeholder="Contraseña">
            </div>
            <button type="submit" class="btn-login">Ingresar</button>
        
            <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Volver al Catálogo Público
        </a>
        </form>
    </div>
</body>
</html>