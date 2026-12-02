<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Username dan password wajib diisi.";

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT id, nama, username, password, role, status
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                'username' => $username
            ]);

            $user = $stmt->fetch();

            if (
                $user &&
                password_verify($password, $user['password'])
            ) {

                if ($user['status'] !== 'aktif') {

                    $error = "Akun Anda sedang tidak aktif. Silakan hubungi administrator.";

                } else {

                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'id'       => $user['id'],
                        'nama'     => $user['nama'],
                        'username' => $user['username'],
                        'role'     => $user['role']
                    ];

                    header("Location: index.php");
                    exit;
                }

            } else {

                $error = "Username atau password yang Anda masukkan salah.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Terjadi kesalahan sistem. Silakan coba kembali.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SI-ARSIP K3</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

    <style>


        body.login-page {
            width: 100%;
            height: 100vh;
            min-height: 0;

            margin: 0;
            padding: 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;

            background:
                radial-gradient(
                    circle at 90% 10%,
                    rgba(67, 143, 200, 0.13),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 5% 90%,
                    rgba(67, 143, 200, 0.10),
                    transparent 30%
                ),
                #F3F7FB;

            font-family: 'Poppins', sans-serif;
        }


        .login-wrapper {
            width: 100%;
            max-width: 1050px;

            height: min(610px, calc(100vh - 40px));
            min-height: 0;

            display: grid;
            grid-template-columns: 0.95fr 1.05fr;

            background: #FFFFFF;

            border: 1px solid #E3EBF3;
            border-radius: 24px;

            overflow: hidden;

            box-shadow:
                0 20px 60px rgba(36, 106, 159, 0.12);

            position: relative;
            z-index: 1;
        }


        .login-info {
            background:
                linear-gradient(
                    145deg,
                    #1B527E,
                    #246A9F 55%,
                    #438FC8
                );

            color: #FFFFFF;

            padding: 50px 50px;

            display: flex;
            flex-direction: column;
            justify-content: center;

            position: relative;
            overflow: hidden;
        }

        .login-info::before {
            content: "";

            position: absolute;

            width: 300px;
            height: 300px;

            border: 35px solid rgba(255,255,255,0.09);

            border-radius: 50%;

            right: -110px;
            top: -100px;
        }

        .login-info::after {
            content: "";

            position: absolute;

            width: 220px;
            height: 220px;

            border: 25px solid rgba(255,255,255,0.08);

            border-radius: 50%;

            left: -100px;
            bottom: -100px;
        }

        .login-brand {
            position: relative;
            z-index: 2;
        }


        .login-logos {
            display: flex;
            align-items: center;
            justify-content: flex-start;

            gap: 28px;

            margin-bottom: 27px;
        }

        .login-logos img {
    display: block;
    object-fit: contain;
    background: transparent;

    filter:
        drop-shadow(0 0 5px rgba(255, 255, 255, 0.65))
        drop-shadow(0 0 12px rgba(255, 255, 255, 0.35));

    transition: transform 0.25s ease;
}
.logo-oku {
    width: 125px;
    height: 145px;
}

.logo-dppkb {
    width: 200px;
    height: 140px;
}

        .login-logos img:hover {
            transform: translateY(-3px);
        }


.archive-icon {
    width: 75px;
    height: 75px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.3);

    border-radius: 18px;

    margin-bottom: 22px;

    color: #FFFFFF;
    font-size: 38px;

    box-shadow: 0 0 15px rgba(255, 255, 255, 0.12);
}

        .login-brand h1 {
            font-size: 40px;
            font-weight: 800;

            letter-spacing: -1px;

            margin-bottom: 5px;

            color: #FFFFFF;
        }

        .login-brand p {
            font-size: 13px;
            line-height: 2;

            color: #EAF4FC;

            margin: 0;

            max-width: 390px;
        }

        .login-info-footer {
            position: absolute;

            bottom: 30px;
            left: 50px;

            font-size: 10px;

            color: rgba(255,255,255,0.7);

            z-index: 2;
        }


        .login-form {
            padding: 65px 65px;

            display: flex;
            flex-direction: column;
            justify-content: center;

            background: #FFFFFF;
        }

        .login-heading {
    margin-bottom: 35px;
}

.login-heading-content {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 18px;
}

.login-heading-logos {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    width: 100%;
    gap: 4px;
    margin-top: -65px;
    margin-bottom: 0;
}

.login-heading-logos img {
    display: block;
    object-fit: contain;
    width: 50px;
    height: 50px;
}

.login-heading-logos img.logo-dppkb {
    width: 100px;
    height: 75px;
}

.login-heading-text {
    width: 100%;
}

        .login-heading h2 {
            font-size: 27px;
            font-weight: 700;

            color: #263F59;

            margin-bottom: 5px;
        }

        .login-heading p {
            font-size: 12px;
            color: #8493A3;

            margin: 0;
        }


        .login-label {
            display: block;

            font-size: 12px;
            font-weight: 600;

            color: #263F59;

            margin-bottom: 9px;
        }

        .login-input-group {
            display: flex;

            min-height: 52px;

            border: 1px solid #DCE6EF;

            border-radius: 10px;

            overflow: hidden;

            transition: .2s;

            background: #FFFFFF;
        }

        .login-input-group:focus-within {
            border-color: #438FC8;

            box-shadow:
                0 0 0 4px rgba(67,143,200,0.10);
        }

        .login-input-icon {
            width: 52px;
            min-width: 52px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #F4F8FC;

            border-right: 1px solid #E3EBF3;

            color: #438FC8;

            font-size: 17px;
        }

        .login-input-group input {
            width: 100%;
            min-width: 0;

            border: none;
            outline: none;

            padding: 0 15px;

            font-family: 'Poppins', sans-serif;

            font-size: 12px;

            color: #263F59;

            background: transparent;
        }

        .login-input-group input::placeholder {
            color: #A5B1BE;
        }

        .password-toggle {
            width: 50px;
            min-width: 50px;

            border: none;

            background: #FFFFFF;

            color: #8493A3;

            font-size: 17px;

            transition: .2s;
        }

        .password-toggle:hover {
            color: #246A9F;
            background: #F4F8FC;
        }

        .login-field {
            margin-bottom: 22px;
        }


        .btn-login {
            width: 100%;
            min-height: 52px;

            border: none;
            border-radius: 10px;

            background:
                linear-gradient(
                    110deg,
                    #246A9F,
                    #438FC8
                );

            color: #FFFFFF;

            font-family: 'Poppins', sans-serif;

            font-size: 13px;
            font-weight: 600;

            transition: .25s;

            box-shadow:
                0 6px 15px rgba(36,106,159,0.15);
        }

        .btn-login:hover {
            background:
                linear-gradient(
                    110deg,
                    #1B527E,
                    #246A9F
                );

            color: #FFFFFF;

            transform: translateY(-2px);

            box-shadow:
                0 9px 20px rgba(36,106,159,0.22);
        }

        .btn-login:active {
            transform: translateY(0);
        }


        .login-alert {
            border-radius: 9px;

            font-size: 11px;

            padding: 12px 14px;

            margin-bottom: 22px;
        }


        .login-footer {
            margin-top: 40px;

            text-align: center;

            color: #9AA7B5;

            font-size: 10px;

            line-height: 1.9;
        }

        .login-footer strong {
            color: #62778B;
            font-weight: 600;
        }


        @media (max-width: 850px) {

            body.login-page {
                height: auto;
                min-height: 100vh;

                padding: 20px;

                overflow-y: auto;
                overflow-x: hidden;
            }

            .login-wrapper {
                max-width: 520px;

                height: auto;
                min-height: 0;

                grid-template-columns: 1fr;
            }

            .login-info {
                min-height: 260px;

                padding: 35px;
            }

            .login-logos {
                gap: 20px;
                margin-bottom: 20px;
            }

            .logo-oku {
                width: 58px;
                height: 72px;
            }

            .logo-dppkb {
                width: 105px;
                height: 70px;
            }

            .login-brand h1 {
                font-size: 26px;
                margin-bottom: 8px;
            }

            .login-brand p {
                font-size: 11px;
                line-height: 1.8;
            }

            .login-info-footer {
                display: none;
            }

            .login-form {
                padding: 40px 35px;
            }

        }


        @media (max-width: 480px) {

            body.login-page {
                padding: 12px;
            }

            .login-wrapper {
                border-radius: 17px;
            }

            .login-info {
                padding: 28px 25px;
                min-height: 220px;
            }

            .login-logos {
                gap: 17px;
                margin-bottom: 17px;
            }

            .logo-oku {
                width: 50px;
                height: 62px;
            }

            .logo-dppkb {
                width: 95px;
                height: 62px;
            }

            .login-brand h1 {
                font-size: 23px;
            }

            .login-form {
                padding: 32px 24px;
            }

            .login-heading h2 {
                font-size: 23px;
            }

            .login-footer {
                margin-top: 28px;
            }

        }


        @media (max-height: 700px) and (min-width: 851px) {

            body.login-page {
                padding: 12px;
            }

            .login-wrapper {
                height: calc(100vh - 24px);
            }

            .login-info {
                padding: 35px 45px;
            }

            .login-form {
                padding: 35px 50px;
            }

            .login-heading {
                margin-bottom: 25px;
            }

            .login-footer {
                margin-top: 25px;
            }

            .login-logos {
                margin-bottom: 18px;
            }

        }

@media (max-width: 850px) {

    .login-heading-content {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .login-heading-text {
        flex: 1;
        min-width: 0;
    }

    .login-heading-text h2 {
        font-size: 19px;
        white-space: nowrap;
    }

    .login-heading-text p {
        font-size: 10px;
    }

    .login-heading-logos {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        width: auto;
        flex-shrink: 0;
        gap: 4px;
        margin: 0;
    }

    .login-heading-logos img {
        width: 30px;
        height: 45px;
    }

    .login-heading-logos img.logo-dppkb {
        width: 75px;
        height: 45px;
    }
}

    </style>

</head>

<body class="login-page">

    <main class="login-wrapper">

        <section class="login-info">

   <div class="login-brand">

    <div class="archive-icon">
        <i class="bi bi-archive-fill"></i>
    </div>

    <h1>SI-ARSIP K3</h1>

                <p>
                   Pusat pengelolaan arsip digital Bidang K3 untuk mendukung administrasi yang lebih tertata dan efisien.
                </p>

            </div>

        </section>


        <section class="login-form">

<div class="login-heading">

    <div class="login-heading-content">

        <div class="login-heading-logos">
            <img class="logo-dppkb" src="assets/img/Dppkb.png" alt="Logo DPPKB">
            <img src="assets/img/Oku%20timur.png" alt="Logo Kabupaten OKU Timur">
        </div>

        <div class="login-heading-text">
            <h2>Selamat Datang!</h2>

            <p>
                Silakan masuk menggunakan akun Anda.
            </p>
        </div>

    </div>

</div>


            <?php if ($error !== ''): ?>

                <div class="alert alert-danger login-alert" role="alert">

                    <i class="bi bi-exclamation-circle-fill me-2"></i>

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <form method="POST" action="login.php">

                <div class="login-field">

                    <label class="login-label" for="username">
                        Username
                    </label>

                    <div class="login-input-group">

                        <span class="login-input-icon">
                            <i class="bi bi-person"></i>
                        </span>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            autocomplete="username"
                            required
                            autofocus>

                    </div>

                </div>


                <div class="login-field">

                    <label class="login-label" for="password">
                        Password
                    </label>

                    <div class="login-input-group">

                        <span class="login-input-icon">
                            <i class="bi bi-lock"></i>
                        </span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Tampilkan password">

                            <i class="bi bi-eye" id="passwordIcon"></i>

                        </button>

                    </div>

                </div>


                <button type="submit" class="btn-login">

                    <i class="bi bi-box-arrow-in-right me-2"></i>

                    Masuk ke Sistem

                </button>

            </form>


            <div class="login-footer">

                <strong>SI-ARSIP K3</strong> &copy; <?= date('Y') ?>

                <br>

                Pusat Pengelolaan Arsip Digital Bidang K3 DPPKB

            </div>

        </section>

    </main>


    <script>

        const togglePassword =
            document.getElementById('togglePassword');

        const passwordInput =
            document.getElementById('password');

        const passwordIcon =
            document.getElementById('passwordIcon');

        togglePassword.addEventListener('click', function () {

            const isPassword =
                passwordInput.type === 'password';

            passwordInput.type =
                isPassword ? 'text' : 'password';

            passwordIcon.className =
                isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';

            togglePassword.setAttribute(
                'aria-label',
                isPassword ? 'Sembunyikan password' : 'Tampilkan password'
            )

        });

    </script>

</body>
</html>
