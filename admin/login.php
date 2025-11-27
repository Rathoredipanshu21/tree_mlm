<?php
session_start();
// Adjust path if config is in a different folder relative to root
include '../config/db.php'; 

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Check user
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Set Session Variables
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['name'] = $row['name'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];

        // Redirect based on Role
        if ($row['role'] == 'master') {
            header("Location: admin/index.php");
        } else {
            header("Location: user/index.php"); // Assuming you have a user folder
        }
        exit();
    } else {
        $error = "Invalid Username or Password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Login Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#115E59', // The requested Teal
                        primaryDark: '#0f524e',
                        primaryLight: '#1d8a84',
                    },
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #f0fdfa;
            background-image: radial-gradient(#115E59 0.5px, transparent 0.5px), radial-gradient(#115E59 0.5px, #f0fdfa 0.5px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            overflow-x: hidden;
        }
        
        /* Floating Animation for background icons */
        @keyframes float {
            0% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
            50% { transform: translateY(-20px) rotate(10deg); opacity: 0.3; }
            100% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
        }
        
        .floating-icon {
            position: absolute;
            color: white;
            animation: float 6s ease-in-out infinite;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .input-group:focus-within i {
            color: #115E59;
            transform: scale(1.1);
        }
        
        .input-group:focus-within input {
            border-color: #115E59;
            box-shadow: 0 0 0 4px rgba(17, 94, 89, 0.1);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="fixed top-0 left-0 w-64 h-64 bg-primary/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob"></div>
    <div class="fixed top-0 right-0 w-64 h-64 bg-teal-300/30 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob animation-delay-2000"></div>
    <div class="fixed -bottom-8 left-20 w-72 h-72 bg-primary/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob animation-delay-4000"></div>

    <div class="relative w-full max-w-5xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row min-h-[600px]" data-aos="zoom-in" data-aos-duration="1000">
        
        <div class="w-full md:w-5/12 bg-primary relative overflow-hidden flex flex-col justify-center items-center text-white p-10">
            
            <i class="fas fa-shield-halved floating-icon text-6xl top-10 left-10" style="animation-delay: 0s;"></i>
            <i class="fas fa-database floating-icon text-5xl bottom-20 left-10" style="animation-delay: 1s;"></i>
            <i class="fas fa-network-wired floating-icon text-7xl top-1/2 right-10" style="animation-delay: 2s;"></i>
            <i class="fas fa-lock floating-icon text-4xl top-20 right-20" style="animation-delay: 3s;"></i>
            <i class="fas fa-fingerprint floating-icon text-8xl -bottom-10 -right-10 opacity-10" style="animation-delay: 4s;"></i>

            <div class="relative z-10 text-center" data-aos="fade-up" data-aos-delay="200">
                <div class="w-24 h-24 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-6 backdrop-blur-sm shadow-lg border border-white/30">
                    <i class="fas fa-user-shield text-4xl text-white"></i>
                </div>
                <h2 class="text-3xl font-bold mb-3 tracking-wide">Welcome Back</h2>
                <p class="text-teal-100 text-sm font-light leading-relaxed px-4">
                    Access your secure dashboard to manage data, view analytics, and control your organization seamlessly.
                </p>
            </div>
            
            <div class="absolute bottom-0 w-full text-center pb-6 text-teal-200/40 text-xs">
                <i class="fas fa-lock mr-1"></i> 256-bit SSL Secured
            </div>
        </div>

        <div class="w-full md:w-7/12 p-8 md:p-14 flex flex-col justify-center bg-white relative">
            
            <div class="mb-10 text-center md:text-left" data-aos="fade-down" data-aos-delay="300">
                <h3 class="text-3xl font-bold text-gray-800 mb-2">Login to Account</h3>
                <p class="text-gray-400 text-sm">Please enter your credentials to proceed.</p>
            </div>

            <?php if($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-600 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3 animate-pulse" data-aos="shake">
                    <div class="bg-red-100 p-2 rounded-full">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <p class="font-bold text-sm">Authentication Failed</p>
                        <p class="text-xs"><?php echo $error; ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                
                <div class="input-group" data-aos="fade-left" data-aos-delay="400">
                    <label class="block text-gray-700 text-sm font-semibold mb-2 ml-1">Username / ID</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400 transition-colors duration-300 group-hover:text-primary"></i>
                        </div>
                        <input type="text" name="username" 
                            class="w-full pl-12 pr-4 py-4 bg-gray-50 rounded-xl border border-gray-200 text-gray-700 focus:outline-none focus:bg-white transition-all duration-300 placeholder-gray-400 font-medium" 
                            placeholder="Enter your username" required>
                    </div>
                </div>

                <div class="input-group" data-aos="fade-left" data-aos-delay="500">
                    <div class="flex justify-between items-center mb-2 ml-1">
                        <label class="block text-gray-700 text-sm font-semibold">Password</label>
                        <a href="#" class="text-xs text-primary hover:text-primaryDark hover:underline font-medium transition">Forgot Password?</a>
                    </div>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-key text-gray-400 transition-colors duration-300 group-hover:text-primary"></i>
                        </div>
                        <input type="password" name="password" 
                            class="w-full pl-12 pr-4 py-4 bg-gray-50 rounded-xl border border-gray-200 text-gray-700 focus:outline-none focus:bg-white transition-all duration-300 placeholder-gray-400 font-medium" 
                            placeholder="••••••••••••" required>
                    </div>
                </div>

                <div class="pt-4" data-aos="fade-up" data-aos-delay="600">
                    <button type="submit" name="login" class="w-full bg-primary hover:bg-primaryDark text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex justify-center items-center gap-3 group">
                        <span>Sign In Now</span>
                        <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </button>
                </div>

                <div class="text-center mt-8 text-gray-400 text-xs" data-aos="fade-in" data-aos-delay="800">
                    <p>Having trouble? <a href="#" class="text-primary font-bold hover:underline">Contact Support</a></p>
                </div>

            </form>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            once: true, // Animation happens only once
            duration: 800, // Animation duration
            offset: 50, // Offset (in px) from the original trigger point
        });
    </script>
</body>
</html>