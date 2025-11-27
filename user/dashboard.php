<?php
session_start();
include '../config/db.php';

// Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_level = $_SESSION['level']; // 1 = SM, 2 = SM1, etc.
$max_depth_from_sm = 5; // The prompt implies the chain goes 5 levels deep
$absolute_max_level = 1 + $max_depth_from_sm; // Level 6 is the hard stop

// --- LOGIC TO ADD MEMBER ---
if(isset($_POST['add_member'])) {
    $new_name = $_POST['name'];
    $new_user = $_POST['username'];
    $new_pass = $_POST['password'];
    
    // 1. Validation
    // Check if this user (parent) has space (max 5)
    $child_count_q = mysqli_query($conn, "SELECT count(*) as total FROM users WHERE parent_id='$user_id'");
    $child_count = mysqli_fetch_assoc($child_count_q)['total'];

    // Check if max level reached
    $next_level = $user_level + 1;

    // Check username uniqueness
    $dup_check = mysqli_query($conn, "SELECT * FROM users WHERE username='$new_user'");

    if($child_count >= 5) {
        $error = "Structure Full: You have already added 5 members.";
    } elseif ($next_level > $absolute_max_level) {
        $error = "This graph is completed. Maximum depth reached.";
    } elseif (mysqli_num_rows($dup_check) > 0) {
        $error = "Username already exists.";
    } else {
        // --- PROCEED WITH REGISTRATION ---
        
        // 1. Get Financial Settings
        $reg_fee = getSetting($conn, 'registration_fee'); // 2500
        $master_cut = getSetting($conn, 'master_cut'); // 2000
        $distributable = $reg_fee - $master_cut; // 500
        $percent_per_level = getSetting($conn, 'level_commission_percent'); // 18

        // 2. Insert New User
        $insert = "INSERT INTO users (name, username, password, parent_id, level, role) VALUES ('$new_name', '$new_user', '$new_pass', '$user_id', '$next_level', 'user')";
        if(mysqli_query($conn, $insert)) {
            $new_member_id = mysqli_insert_id($conn);

            // 3. DISTRIBUTE COMMISSION
            
            // A. Send 2000 to Master Admin (ID 1)
            mysqli_query($conn, "UPDATE users SET wallet = wallet + $master_cut WHERE id = 1");
            mysqli_query($conn, "INSERT INTO transactions (user_id, amount, description) VALUES (1, $master_cut, 'Master Cut from joining of $new_user')");

            // B. Distribute the remaining 500
            $remaining_pool = $distributable;
            $current_upline_id = $user_id; // Start with the direct sponsor
            
            // We loop upwards until we hit Level 1 (The SM)
            // Logic: Immediate parent gets 18%, Parent's parent gets 18%... 
            // The Level 1 User (SM) gets whatever is left.
            
            while(true) {
                // Fetch current upline details
                $upline_q = mysqli_query($conn, "SELECT id, parent_id, level FROM users WHERE id='$current_upline_id'");
                $upline_data = mysqli_fetch_assoc($upline_q);
                
                if(!$upline_data) break; // Should not happen if DB integrity is good
                
                if ($upline_data['level'] == 1) {
                    // This is the SALES MANAGER (Root of this tree)
                    // They get the REMAINDER of the pool
                    $amount = $remaining_pool;
                    mysqli_query($conn, "UPDATE users SET wallet = wallet + $amount WHERE id = '{$upline_data['id']}'");
                    mysqli_query($conn, "INSERT INTO transactions (user_id, amount, description) VALUES ('{$upline_data['id']}', $amount, 'Manager Bonus from $new_user')");
                    break; // Stop distribution
                } else {
                    // This is a middle-man (SM1, SM1A, etc.)
                    // They get 18% of the ORIGINAL distributable amount (18% of 500 = 90)
                    $amount = ($distributable * $percent_per_level) / 100;
                    
                    // Deduct from pool
                    $remaining_pool -= $amount;
                    
                    mysqli_query($conn, "UPDATE users SET wallet = wallet + $amount WHERE id = '{$upline_data['id']}'");
                    mysqli_query($conn, "INSERT INTO transactions (user_id, amount, description) VALUES ('{$upline_data['id']}', $amount, 'Level Commission from $new_user')");
                    
                    // Move to next parent up
                    $current_upline_id = $upline_data['parent_id'];
                    
                    // Safety break if we hit master (Level 0) unexpectedly
                    if($current_upline_id == 1) break; 
                }
            }

            $success = "Member Added Successfully & Commissions Distributed!";
        } else {
            $error = "Database Error.";
        }
    }
}

// Fetch User Data
$me = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
$my_children = mysqli_query($conn, "SELECT * FROM users WHERE parent_id='$user_id'");
$child_count = mysqli_num_rows($my_children);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        /* Custom Scrollbar for Modal */
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow-x: hidden; overflow-y: hidden !important; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <span class="text-xl font-bold text-blue-600"><i class="fas fa-network-wired"></i> MATRIX SYSTEM</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-500">Welcome, <b><?php echo $me['name']; ?></b> (L-<?php echo $me['level']; ?>)</span>
                    <a href="../logout.php" class="text-red-500 hover:text-red-700 font-medium">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
        
        <?php if(isset($success)) echo "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4' role='alert'>$success</div>"; ?>
        <?php if(isset($error)) echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4' role='alert'>$error</div>"; ?>

        <!-- Stats Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white" data-aos="fade-up" data-aos-delay="100">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-blue-100">Current Wallet</p>
                        <h2 class="text-3xl font-bold">₹ <?php echo number_format($me['wallet'], 2); ?></h2>
                    </div>
                    <i class="fas fa-wallet text-4xl opacity-50"></i>
                </div>
            </div>

            <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white" data-aos="fade-up" data-aos-delay="200">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-purple-100">Team Members</p>
                        <h2 class="text-3xl font-bold"><?php echo $child_count; ?> / 5</h2>
                    </div>
                    <i class="fas fa-users text-4xl opacity-50"></i>
                </div>
            </div>

            <div class="bg-gradient-to-r from-pink-500 to-pink-600 rounded-xl shadow-lg p-6 text-white" data-aos="fade-up" data-aos-delay="300">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-pink-100">My Level</p>
                        <h2 class="text-3xl font-bold">Level <?php echo $me['level']; ?></h2>
                    </div>
                    <i class="fas fa-layer-group text-4xl opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Action Area -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8" data-aos="fade-up">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800">My Downline</h3>
                
                <?php if($child_count < 5 && $me['level'] < $absolute_max_level): ?>
                    <button onclick="toggleModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-full shadow-lg transition transform hover:-translate-y-1">
                        <i class="fas fa-user-plus mr-2"></i> Add New Member
                    </button>
                <?php else: ?>
                    <span class="bg-gray-200 text-gray-600 py-2 px-4 rounded-full font-bold">
                        <?php echo ($me['level'] >= $absolute_max_level) ? "Graph Completed" : "Team Full (5/5)"; ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 uppercase text-sm leading-normal">
                            <th class="py-3 px-6 text-left">Name</th>
                            <th class="py-3 px-6 text-left">Username</th>
                            <th class="py-3 px-6 text-left">Password</th>
                            <th class="py-3 px-6 text-center">Date Joined</th>
                            <th class="py-3 px-6 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php
                        if($child_count > 0) {
                            mysqli_data_seek($my_children, 0); // Reset pointer
                            while($child = mysqli_fetch_assoc($my_children)) {
                                echo "<tr class='border-b border-gray-200 hover:bg-gray-100'>
                                    <td class='py-3 px-6 text-left whitespace-nowrap font-bold'>{$child['name']}</td>
                                    <td class='py-3 px-6 text-left'>{$child['username']}</td>
                                    <td class='py-3 px-6 text-left text-red-500'>{$child['password']}</td>
                                    <td class='py-3 px-6 text-center'>".date('d M Y', strtotime($child['created_at']))."</td>
                                    <td class='py-3 px-6 text-center'><span class='bg-green-200 text-green-600 py-1 px-3 rounded-full text-xs'>Active</span></td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4'>No members added yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL -->
    <div class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-50">
        <div class="modal-overlay absolute w-full h-full bg-gray-900 opacity-50"></div>
        
        <div class="modal-container bg-white w-11/12 md:max-w-md mx-auto rounded shadow-lg z-50 overflow-y-auto transform scale-95 transition-transform duration-300">
            
            <div class="modal-content py-4 text-left px-6">
                <!--Title-->
                <div class="flex justify-between items-center pb-3 border-b">
                    <p class="text-2xl font-bold text-gray-800">Add New Member</p>
                    <div class="modal-close cursor-pointer z-50" onclick="toggleModal()">
                        <svg class="fill-current text-black" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18">
                            <path d="M14.53 4.53l-1.06-1.06L9 7.94 4.53 3.47 3.47 4.53 7.94 9l-4.47 4.47 1.06 1.06L9 10.06l4.47 4.47 1.06-1.06L10.06 9z"></path>
                        </svg>
                    </div>
                </div>

                <!--Body-->
                <form method="POST" class="mt-4">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Full Name</label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" name="name" type="text" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" name="username" type="text" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Password (No Hash)</label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" name="password" type="text" required>
                    </div>
                    
                    <div class="bg-blue-50 p-3 rounded mb-4 text-sm text-blue-800 border border-blue-200">
                        <i class="fas fa-info-circle"></i> Registration Fee: <b>₹ <?php echo getSetting($conn, 'registration_fee'); ?></b> (Dynamic)
                    </div>

                    <!--Footer-->
                    <div class="flex justify-end pt-2">
                        <button type="button" class="px-4 py-2 bg-transparent p-3 rounded-lg text-blue-500 hover:bg-gray-100 hover:text-blue-400 mr-2" onclick="toggleModal()">Cancel</button>
                        <button type="submit" name="add_member" class="px-4 py-2 bg-blue-600 text-white p-3 rounded-lg hover:bg-blue-500">Add & Pay</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        var openmodal = document.querySelectorAll('.modal-open')
        const body = document.querySelector('body')
        const modal = document.querySelector('.modal')
        const modalContainer = document.querySelector('.modal-container')

        function toggleModal () {
            modal.classList.toggle('opacity-0')
            modal.classList.toggle('pointer-events-none')
            body.classList.toggle('modal-active')
            modalContainer.classList.toggle('scale-95')
            modalContainer.classList.toggle('scale-100')
        }
        
        // Close modal when clicking outside
        modal.addEventListener('click', function(event){
             const isClosest = event.target.closest('.modal-content');
             if(!isClosest && modal.classList.contains('opacity-0') === false){
                toggleModal();
             }
        })
    </script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>AOS.init();</script>
</body>
</html>