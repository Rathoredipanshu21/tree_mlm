<?php
session_start();
include '../config/db.php';

// Security: Only Master allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'master') {
    header("Location: ../index.php");
    exit();
}

$msg = "";
$error = "";

// 1. Update Settings Logic
if(isset($_POST['update_settings'])) {
    $fee = $_POST['reg_fee'];
    $cut = $_POST['master_cut'];
    mysqli_query($conn, "UPDATE settings SET meta_value='$fee' WHERE meta_key='registration_fee'");
    mysqli_query($conn, "UPDATE settings SET meta_value='$cut' WHERE meta_key='master_cut'");
    $msg = "Settings Updated Successfully!";
}

// 2. Add Sales Manager (Level 1) Logic
if(isset($_POST['add_sm'])) {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $master_id = $_SESSION['user_id'];

    // Limit Check: Master can only add 5 SMs
    $count_q = mysqli_query($conn, "SELECT count(*) as total FROM users WHERE parent_id='$master_id'");
    $count_res = mysqli_fetch_assoc($count_q);

    if($count_res['total'] >= 5) {
        $error = "Limit Reached: You have already added 5 Sales Managers.";
    } else {
        // Username Check
        $check_u = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
        if(mysqli_num_rows($check_u) > 0) {
            $error = "Username already taken.";
        } else {
            // Insert Level 1 User
            $sql = "INSERT INTO users (name, username, password, parent_id, level, role) VALUES ('$name', '$username', '$password', '$master_id', 1, 'user')";
            if(mysqli_query($conn, $sql)) {
                $msg = "Sales Manager Added Successfully!";
            } else {
                $error = "Database Error.";
            }
        }
    }
}

$reg_fee = getSetting($conn, 'registration_fee');
$master_cut = getSetting($conn, 'master_cut');
$balance = getBalance($conn, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        .theme-bg { background-color: #115E59; }
        .theme-text { color: #115E59; }
        .theme-border { border-color: #115E59; }
        .sidebar-link:hover { background-color: rgba(255,255,255,0.1); }
    </style>
</head>
<body class="bg-gray-50 font-sans">

    <div class="flex min-h-screen">
        <!-- SIDEBAR -->
        <aside class="w-64 theme-bg text-white shadow-2xl fixed h-full z-20 flex flex-col transition-all duration-300">
            <div class="p-6 text-center border-b border-teal-800">
                <i class="fas fa-crown text-4xl text-yellow-400 mb-2 animate-bounce"></i>
                <h1 class="text-2xl font-bold tracking-wider">MASTER ADMIN</h1>
                <p class="text-teal-200 text-xs mt-1">Control Panel</p>
            </div>
            
            <nav class="flex-1 mt-6 px-4 space-y-3">
                <a href="index.php" class="flex items-center gap-4 px-4 py-3 bg-white text-[#115E59] rounded-lg shadow-md font-semibold transition transform hover:scale-105">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="tree.php" class="flex items-center gap-4 px-4 py-3 text-white sidebar-link rounded-lg transition hover:pl-6">
                    <i class="fas fa-network-wired"></i> Genealogy Tree
                </a>
            </nav>

            <div class="p-4 border-t border-teal-800">
                <a href="../logout.php" class="flex items-center justify-center gap-2 w-full bg-red-500 hover:bg-red-600 text-white py-2 rounded-lg transition shadow-lg">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 ml-64 p-8 overflow-y-auto">
            <!-- Header -->
            <header class="flex justify-between items-center mb-10" data-aos="fade-down">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                        <i class="fas fa-columns theme-text"></i> Dashboard Overview
                    </h2>
                    <p class="text-gray-500 mt-1">Welcome back, Master Admin</p>
                </div>
                <div class="bg-white px-6 py-3 rounded-full shadow-md border border-gray-200 flex items-center gap-3">
                    <div class="bg-green-100 p-2 rounded-full">
                        <i class="fas fa-wallet text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Total Earnings</p>
                        <p class="text-xl font-bold text-green-700">₹ <?php echo number_format($balance, 2); ?></p>
                    </div>
                </div>
            </header>

            <!-- Alerts -->
            <?php if($msg): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center gap-3" data-aos="flip-up">
                <i class="fas fa-check-circle text-xl"></i>
                <p><?php echo $msg; ?></p>
            </div>
            <?php endif; ?>
            
            <?php if($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex items-center gap-3" data-aos="flip-up">
                <i class="fas fa-exclamation-triangle text-xl"></i>
                <p><?php echo $error; ?></p>
            </div>
            <?php endif; ?>

            <!-- Action Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
                
                <!-- Add Manager Card -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden hover:shadow-2xl transition-shadow duration-300" data-aos="fade-right" data-aos-delay="100">
                    <div class="theme-bg p-4 text-white flex justify-between items-center">
                        <h3 class="font-bold text-lg"><i class="fas fa-user-plus mr-2"></i> Add Sales Manager</h3>
                        <span class="text-xs bg-white/20 px-2 py-1 rounded">Level 1</span>
                    </div>
                    <div class="p-6">
                        <form method="POST" class="space-y-4">
                            <div class="relative">
                                <i class="fas fa-user absolute left-3 top-3.5 text-gray-400"></i>
                                <input type="text" name="name" placeholder="Full Name" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-[#115E59] transition" required>
                            </div>
                            <div class="relative">
                                <i class="fas fa-at absolute left-3 top-3.5 text-gray-400"></i>
                                <input type="text" name="username" placeholder="Username" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-[#115E59] transition" required>
                            </div>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-3.5 text-gray-400"></i>
                                <input type="text" name="password" placeholder="Password" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-[#115E59] transition" required>
                            </div>
                            <button type="submit" name="add_sm" class="w-full theme-bg text-white py-3 rounded-lg font-bold hover:bg-teal-900 transition flex items-center justify-center gap-2">
                                <i class="fas fa-plus-circle"></i> Create Account
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Settings Card -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden hover:shadow-2xl transition-shadow duration-300" data-aos="fade-left" data-aos-delay="200">
                    <div class="bg-slate-800 p-4 text-white flex justify-between items-center">
                        <h3 class="font-bold text-lg"><i class="fas fa-cogs mr-2"></i> System Settings</h3>
                        <i class="fas fa-sliders-h opacity-50"></i>
                    </div>
                    <div class="p-6">
                        <form method="POST" class="space-y-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-600 mb-2"><i class="fas fa-rupee-sign mr-1"></i> Registration Fee</label>
                                <input type="number" name="reg_fee" value="<?php echo $reg_fee; ?>" class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-slate-800 transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-600 mb-2"><i class="fas fa-cut mr-1"></i> Master's Share</label>
                                <input type="number" name="master_cut" value="<?php echo $master_cut; ?>" class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:border-slate-800 transition">
                            </div>
                            <button type="submit" name="update_settings" class="w-full bg-slate-800 text-white py-3 rounded-lg font-bold hover:bg-slate-900 transition flex items-center justify-center gap-2">
                                <i class="fas fa-save"></i> Update System
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden" data-aos="fade-up" data-aos-delay="300">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-bold text-xl text-gray-800"><i class="fas fa-users theme-text mr-2"></i> Direct Sales Managers</h3>
                    <span class="bg-teal-100 text-teal-800 text-xs font-bold px-3 py-1 rounded-full">Level 1 Only</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="theme-bg text-white text-sm uppercase tracking-wider">
                                <th class="p-4 font-semibold rounded-tl-lg"><i class="fas fa-user mr-2"></i> Name</th>
                                <th class="p-4 font-semibold"><i class="fas fa-id-badge mr-2"></i> Username</th>
                                <th class="p-4 font-semibold"><i class="fas fa-key mr-2"></i> Password</th>
                                <th class="p-4 font-semibold rounded-tr-lg"><i class="fas fa-wallet mr-2"></i> Wallet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php
                            $sms = mysqli_query($conn, "SELECT * FROM users WHERE parent_id = '".$_SESSION['user_id']."'");
                            if(mysqli_num_rows($sms) > 0) {
                                while($row = mysqli_fetch_assoc($sms)) {
                                    echo "<tr class='hover:bg-teal-50 transition duration-150'>
                                        <td class='p-4 font-medium text-gray-700'>{$row['name']}</td>
                                        <td class='p-4 text-gray-600'>@{$row['username']}</td>
                                        <td class='p-4 text-gray-500 font-mono'>{$row['password']}</td>
                                        <td class='p-4 font-bold text-green-600'>₹ ".number_format($row['wallet'], 2)."</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='p-8 text-center text-gray-400 italic'>No Sales Managers added yet.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true,
            easing: 'ease-out-cubic'
        });
    </script>
</body>
</html>