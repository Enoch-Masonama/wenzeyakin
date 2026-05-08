<?php
require_once 'db.php';

session_start();

$error = '';
$success = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    if (!empty($phone) && !empty($password)) {
        // Vérifier l'utilisateur dans la table utilisateur
        $stmt = $conn->prepare("SELECT id_utilisateur, telephone, motdepasse, role, statut FROM utilisateur WHERE telephone = ?");
        $stmt->bind_param('s', $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Vérifier le mot de passe (comparaison avec hash)
            if (password_verify($password, $user['motdepasse'])) {
                // Vérifier le statut
                if ($user['statut'] === 'actif') {
                    // Authentification réussie
                    $_SESSION['user_id'] = $user['id_utilisateur'];
                    $_SESSION['user_phone'] = $user['telephone'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Redirection selon le rôle
                    if ($user['role'] === 'livreur') {
                        header('Location: tb_livreur.php');
                        exit();
                    } elseif ($user['role'] === 'admin') {
                        header('Location: tb_admin.php');
                        exit();
                    } else {
                        $error = 'Rôle non reconnu. Contactez l\'administrateur.';
                    }
                } else {
                    $error = 'Votre compte est désactivé. Contactez l\'administrateur.';
                }
            } else {
                $error = 'Mot de passe incorrect.';
            }
        } else {
            $error = 'Numéro de téléphone non trouvé.';
        }
        
        $stmt->close();
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Wenze ya Kin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --cream: #FCF9F2;
            --terracotta: #C96A4B;
            --terracotta-deep: #B25336;
            --terracotta-soft: #E2A88E;
            --anthracite: #2A2A2A;
            --anthracite-light: #3E3E3E;
            --sand-light: #F3EFE6;
            --border-soft: #EADDCB;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--cream);
            color: var(--anthracite);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
        }

        /* Header */
        header {
            background: white;
            border-bottom: 1px solid var(--border-soft);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            height: 80px;
            display: flex;
            align-items: center;
        }

        .header-container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            cursor: pointer;
            flex-shrink: 0;
            text-decoration: none;
            transform: translateY(5px);
        }

        .logo img {
            height: 100px;
            width: auto;
        }

        .back-link {
            color: var(--terracotta);
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .back-link:hover {
            color: var(--terracotta-deep);
            transform: translateX(-5px);
        }

        /* Main content */
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 100px 20px 40px;
            min-height: 100vh;
        }

        .login-container {
            background: white;
            padding: 3rem;
            border-radius: 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05);
            max-width: 450px;
            width: 100%;
            animation: fadeIn 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border-soft);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-header h2 {
            color: var(--anthracite);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.8rem;
            letter-spacing: -0.02em;
        }

        .login-header p {
            color: var(--anthracite-light);
            font-size: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.6rem;
            font-weight: 600;
            color: var(--anthracite);
            font-size: 0.9rem;
        }

        .form-group input {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid var(--sand-light);
            border-radius: 16px;
            font-size: 1rem;
            outline: none;
            transition: 0.3s;
            font-family: inherit;
        }

        .form-group input:focus {
            border-color: var(--terracotta);
            background: white;
            box-shadow: 0 0 0 4px rgba(201, 106, 75, 0.05);
        }

        .form-group input::placeholder {
            color: #adb5bd;
        }

        .password-container {
            position: relative;
        }

        .password-container input {
            padding-right: 3rem;
        }

        .toggle-password {
            position: absolute;
            right: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #adb5bd;
            font-size: 1.2rem;
            transition: 0.3s;
        }

        .toggle-password:hover {
            color: var(--terracotta);
        }

        .btn-login {
            width: 100%;
            background: var(--terracotta);
            color: white;
            border: none;
            padding: 1.1rem;
            border-radius: 16px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            box-shadow: 0 4px 15px rgba(201, 106, 75, 0.2);
        }

        .btn-login:hover {
            background: var(--terracotta-deep);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(201, 106, 75, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .login-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--sand-light);
        }

        .login-footer p {
            color: var(--anthracite-light);
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .error-message {
            background: #FFF5F5;
            color: #C53030;
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border-left: 4px solid #F56565;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .success-message {
            background: #F0FFF4;
            color: #22543D;
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border-left: 4px solid #48BB78;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                height: 70px;
            }
            .header-container {
                padding: 0 1.5rem;
            }

            .logo {
                font-size: 1.4rem;
            }

            .main-content {
                padding: 80px 1.5rem 30px;
            }

            .login-container {
                padding: 2.5rem 1.5rem;
                border-radius: 24px;
            }

            .login-header h2 {
                font-size: 1.3rem;
            }
            
            .login-header p {
                font-size: 0.75rem;
            }
            
            .form-group label {
                font-size: 0.7rem;
            }
            
            .form-group input {
                font-size: 0.85rem;
                padding: 0.7rem 0.9rem;
            }
            
            .btn-login {
                font-size: 0.9rem;
                padding: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo" style="cursor: default;">
                <img src="multimedias/logo.png" alt="Wenze ya Kin">
            </div>
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </header>

    <div class="main-content">
        <div class="login-container">
            <div class="login-header">
                <h2>Connexion Admin</h2>
                <p>Accédez à votre tableau de bord</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="phone">Numéro de téléphone</label>
                    <input 
                        type="tel" 
                        id="phone" 
                        name="phone" 
                        required 
                        placeholder="Entrez votre numéro"
                        pattern="[0-9]+"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="password-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            placeholder="Entrez votre mot de passe"
                        >
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
            
            <div class="login-footer">
                <p> Administration</p>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>