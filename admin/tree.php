<?php
session_start();
include '../config/db.php';

// Security: If not logged in, go to Login Page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'master') {
    header("Location: ../index.php");
    exit();
}

// Helpers
function getDownlineCount($conn, $id) {
    $res = mysqli_query($conn, "SELECT count(*) as total FROM users WHERE parent_id='$id'");
    $data = mysqli_fetch_assoc($res);
    return $data['total'];
}

function buildTree($parent_id, $conn) {
    $sql = "SELECT * FROM users WHERE parent_id = '$parent_id'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            $child_count = getDownlineCount($conn, $row['id']);
            $colorClass = match ($row['level']) {
                1 => 'bg-purple-600',
                2 => 'bg-blue-600',
                3 => 'bg-green-600',
                4 => 'bg-yellow-500',
                5 => 'bg-red-500',
                default => 'bg-gray-500'
            };

            // Removed data-aos animation attributes to ensure visibility
            echo "<li>";
            echo "<a href='javascript:void(0)' onclick='openModal(" . json_encode($row) . ")' class='tree-node group'>";
                echo "<div class='flex flex-col items-center gap-2 p-3 rounded-xl shadow-lg transition-all duration-300 transform group-hover:-translate-y-2 group-hover:shadow-2xl bg-white border-2 border-transparent group-hover:border-[#115E59] relative z-10 min-w-[120px]'>";
                    echo "<div class='w-12 h-12 rounded-full $colorClass text-white flex items-center justify-center shadow-md text-lg font-bold border-4 border-white ring-2 ring-gray-100'><i class='fas fa-user'></i></div>";
                    echo "<div class='text-center'><p class='font-bold text-[#115E59] text-sm truncate w-24'>{$row['name']}</p><p class='text-xs text-gray-500 font-medium'>Level {$row['level']}</p></div>";
                    if($child_count > 0) {
                        echo "<span class='absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow border-2 border-white'>$child_count</span>";
                    }
                echo "</div>";
            echo "</a>";
            buildTree($row['id'], $conn);
            echo "</li>";
        }
        echo "</ul>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Genealogy Tree</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Removed AOS CSS since we aren't using it for the tree nodes anymore -->
    <style>
        .theme-bg { background-color: #115E59; }
        .theme-text { color: #115E59; }
        
        /* Tree CSS */
        .tree { width: max-content; min-width: 100%; padding: 40px; }
        .tree ul { padding-top: 20px; position: relative; transition: all 0.5s; display: flex; justify-content: center; }
        .tree li { float: left; text-align: center; list-style-type: none; position: relative; padding: 20px 5px 0 5px; transition: all 0.5s; }
        .tree li::before, .tree li::after { content: ''; position: absolute; top: 0; right: 50%; border-top: 2px solid #cbd5e1; width: 50%; height: 20px; z-index: 0; }
        .tree li::after { right: auto; left: 50%; border-left: 2px solid #cbd5e1; }
        .tree li:only-child::after, .tree li:only-child::before { display: none; }
        .tree li:only-child { padding-top: 0; }
        .tree li:first-child::before, .tree li:last-child::after { border: 0 none; }
        .tree li:last-child::before{ border-right: 2px solid #cbd5e1; border-radius: 0 10px 0 0; }
        .tree li:first-child::after{ border-radius: 10px 0 0 0; }
        .tree ul ul::before{ content: ''; position: absolute; top: 0; left: 50%; border-left: 2px solid #cbd5e1; width: 0; height: 20px; z-index: 0; }
        .tree li a:hover+ul li::after, .tree li a:hover+ul li::before, .tree li a:hover+ul::before, .tree li a:hover+ul ul::before { border-color: #115E59; transition: border-color 0.3s ease; }
    </style>
</head>
<body class="bg-gray-100 overflow-hidden font-sans">

    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-20 md:w-64 theme-bg text-white flex flex-col flex-shrink-0 transition-all duration-300 shadow-2xl z-20">
            <div class="h-20 flex items-center justify-center md:justify-start md:px-6 border-b border-teal-800">
                <i class="fas fa-crown text-yellow-400 text-2xl mr-0 md:mr-3"></i> 
                <span class="font-bold text-xl hidden md:inline tracking-wider">MASTER</span>
            </div>
            <nav class="flex-1 mt-6 space-y-2 px-2">
                <a href="index.php" class="flex items-center gap-4 px-4 py-3 text-teal-100 hover:bg-white/10 rounded-lg transition">
                    <i class="fas fa-tachometer-alt"></i> <span class="hidden md:inline font-medium">Dashboard</span>
                </a>
                <a href="tree.php" class="flex items-center gap-4 px-4 py-3 bg-white text-[#115E59] shadow-lg rounded-lg transition font-bold">
                    <i class="fas fa-network-wired"></i> <span class="hidden md:inline">Genealogy Tree</span>
                </a>
            </nav>
            <div class="p-4 border-t border-teal-800">
                <a href="../logout.php" class="flex items-center justify-center md:justify-start gap-4 px-4 py-3 text-red-300 hover:text-white hover:bg-red-600/20 rounded-lg transition">
                    <i class="fas fa-sign-out-alt"></i> <span class="hidden md:inline font-medium">Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col h-screen overflow-hidden relative">
            <div class="h-20 bg-white shadow-sm flex items-center justify-between px-8 z-20 relative">
                <h2 class="text-2xl font-bold theme-text flex items-center gap-2"><i class="fas fa-sitemap"></i> Organization</h2>
                <div class="hidden lg:flex items-center gap-4 bg-gray-50 px-4 py-2 rounded-full border">
                    <span class="text-xs text-gray-600"><span class="w-3 h-3 inline-block rounded-full bg-purple-600 mr-1"></span>Lvl 1</span>
                    <span class="text-xs text-gray-600"><span class="w-3 h-3 inline-block rounded-full bg-blue-600 mr-1"></span>Lvl 2</span>
                </div>
            </div>

            <!-- Scrollable Area -->
            <div class="flex-1 overflow-auto bg-gray-100 p-10 relative">
                <div class="tree mx-auto mt-10">
                    <ul>
                        <li>
                            <a href="javascript:void(0)" onclick="openModal({'name':'Master Admin','username':'admin','level':0,'wallet':'<?php echo getBalance($conn, 1); ?>', 'created_at':'System Origin'})">
                                <div class="flex flex-col items-center gap-2 p-4 rounded-2xl shadow-2xl theme-bg text-white relative z-10 min-w-[150px] border-4 border-yellow-400 hover:scale-110 transition">
                                    <div class="w-14 h-14 rounded-full bg-white text-[#115E59] flex items-center justify-center text-2xl shadow-inner border-4 border-yellow-400"><i class="fas fa-crown"></i></div>
                                    <div class="text-center"><p class="font-bold text-lg">MASTER</p><span class="bg-yellow-400 text-[#115E59] text-[10px] font-bold px-2 py-0.5 rounded-full uppercase">Root</span></div>
                                </div>
                            </a>
                            <?php buildTree(1, $conn); ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- CENTERED MODAL -->
    <div id="infoModal" class="fixed inset-0 z-50 hidden flex items-center justify-center" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop" onclick="closeModal()"></div>
        <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all scale-90 opacity-0 w-full max-w-md m-4" id="modalPanel">
            <div class="theme-bg p-6 relative overflow-hidden">
                <i class="fas fa-user-circle absolute -bottom-4 -right-4 text-9xl text-white opacity-10"></i>
                <button onclick="closeModal()" class="absolute top-4 right-4 text-teal-200 hover:text-white transition"><i class="fas fa-times text-xl"></i></button>
                <div class="flex items-center gap-4 relative z-10">
                    <div class="bg-white/20 p-3 rounded-full backdrop-blur-sm"><i class="fas fa-user text-2xl text-white"></i></div>
                    <div><h3 class="text-xl font-bold text-white leading-tight" id="mName">User Name</h3><p class="text-teal-200 text-sm" id="mUser">@username</p></div>
                </div>
            </div>
            <div class="px-6 py-6 bg-white">
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-100 text-center"><p class="text-gray-400 text-xs uppercase font-bold tracking-wider mb-1">Rank</p><p class="text-xl font-bold theme-text" id="mLevel">Level 1</p></div>
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-100 text-center"><p class="text-gray-400 text-xs uppercase font-bold tracking-wider mb-1">Earnings</p><p class="text-xl font-bold text-green-600" id="mWallet">₹ 0</p></div>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center p-3 rounded-lg hover:bg-gray-50 transition"><span class="text-gray-500 text-sm">Joined On</span><span class="font-semibold text-gray-700 text-sm" id="mDate">2023-01-01</span></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('infoModal');
        const backdrop = document.getElementById('modalBackdrop');
        const panel = document.getElementById('modalPanel');

        function openModal(data) {
            document.getElementById('mName').innerText = data.name;
            document.getElementById('mUser').innerText = '@' + data.username;
            document.getElementById('mLevel').innerText = data.level == 0 ? 'Admin' : 'Level ' + data.level;
            document.getElementById('mWallet').innerText = '₹ ' + parseFloat(data.wallet).toLocaleString();
            document.getElementById('mDate').innerText = data.created_at ? data.created_at.split(' ')[0] : 'N/A';
            modal.classList.remove('hidden');
            setTimeout(() => { backdrop.classList.remove('opacity-0'); panel.classList.remove('opacity-0', 'scale-90'); panel.classList.add('scale-100'); }, 10);
        }
        function closeModal() {
            backdrop.classList.add('opacity-0'); panel.classList.remove('scale-100'); panel.classList.add('opacity-0', 'scale-90');
            setTimeout(() => { modal.classList.add('hidden'); }, 300);
        }
    </script>
</body>
</html>