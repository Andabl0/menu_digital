<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión · Tacos Andablo</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome para el ojito de la contraseña -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Estilos específicos del Login -->
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>

    <!-- Tarjeta Principal Dividida en 2 Columnas -->
    <div class="login-card">

        <!-- Lado Izquierdo: Banner visual con degradado Andablo -->
        <div class="login-banner">
            <!-- Círculos decorativos traslúcidos -->
            <div class="circle-decor circle-decor-top"></div>
            <div class="circle-decor circle-decor-bottom"></div>

            <div class="login-banner-content">
                <img src="../img/logo.png" alt="Logo Tacos Andablo" class="login-banner-logo">
                <h1 class="login-banner-title">¡Bienvenido de nuevo!</h1>
                <p class="login-banner-text">Inicia sesión para acceder a tu cuenta y gestionar tus pedidos.</p>
            </div>
        </div>

        <!-- Lado Derecho: Formulario Limpio -->
        <div class="login-form-side">
            <h2 class="login-form-title">Iniciar Sesión</h2>

            <!-- Formulario listo para procesar en PHP -->
            <form id="form-login" method="POST" action="login.php">
                
                <!-- Campo de Correo Electrónico -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            placeholder="Ingresa tu correo" 
                            required 
                            autocomplete="email"
                        >
                    </div>
                </div>

                <!-- Campo de Contraseña con botón de ojito -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input input-with-icon" 
                            placeholder="Contraseña" 
                            required 
                            autocomplete="current-password"
                        >
                        <button type="button" id="btn-toggle-password" class="btn-toggle-eye" aria-label="Mostrar u ocultar contraseña">
                            <i class="fa-regular fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>

                <!-- Botón Principal de Envío -->
                <button type="submit" id="btn-login" name="btn_login" class="btn-submit-login">
                    Iniciar Sesión
                </button>

                <!-- Enlace inferior -->
                <p class="login-footer-text">
                    ¿Eres nuevo aquí? <a href="#" id="link-register">Crear una cuenta</a>
                </p>

            </form>
        </div>

    </div>

    <!-- Script opcional y súper básico de 6 líneas para alternar el ojito de la contraseña -->
    <script src="../js/session.js"></script>
</body>
</html>
