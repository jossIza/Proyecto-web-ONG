<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - ONG Manos Unidas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .toast {
            position: fixed; bottom: 24px; right: 24px; z-index: 9999;
            min-width: 300px; max-width: 420px;
            padding: 16px 20px; border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
            display: flex; align-items: center; gap: 12px;
            animation: slideIn .35s ease;
        }
        @keyframes slideIn { from { transform: translateY(80px); opacity:0; } to { transform: translateY(0); opacity:1; } }
        .toast.success { background:#d1fae5; border-left:5px solid #059669; color:#065f46; }
        .toast.error   { background:#fee2e2; border-left:5px solid #dc2626; color:#991b1b; }
        .toast.info    { background:#dbeafe; border-left:5px solid #2563eb; color:#1e3a8a; }
        .btn-loading { opacity:.7; pointer-events:none; }
        
        .stat-card { transition: transform .2s, box-shadow .2s; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px rgba(0,0,0,.1); }
        .pill { display:inline-block; padding:2px 10px; border-radius:20px; font-size:.72rem; font-weight:700; }
        .pill-green  { background:#d1fae5; color:#065f46; }
        .pill-yellow { background:#fef3c7; color:#92400e; }
        .pill-blue   { background:#dbeafe; color:#1e40af; }
        .pill-red    { background:#fee2e2; color:#991b1b; }
        .pill-gray   { background:#f1f5f9; color:#475569; }
        .admin-table tr:nth-child(even) td { background:#f8fafc; }
        .admin-table tr:hover td { background:#e0f2fe; }
        .admin-table td, .admin-table th { padding:8px 12px; font-size:.84rem; }
    </style>
</head>
<body class="bg-gray-50">

<header class="bg-gradient-to-r from-teal-800 to-teal-600 text-white shadow-lg sticky top-0 z-50">
    <div class="container mx-auto px-4 py-4">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-3">
                <i class="fas fa-shield-alt text-3xl"></i>
                <div>
                    <h1 class="text-2xl font-bold">Panel de Administración</h1>
                    <p class="text-teal-200 text-sm">ONG Manos Unidas</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <a href="index.php" class="bg-white bg-opacity-20 hover:bg-opacity-30 px-4 py-2 rounded-lg transition duration-300">
                    <i class="fas fa-home mr-2"></i> Ir al Sitio Público
                </a>
                
                <div class="relative">
                    <button id="admin-perfil-btn" class="flex items-center gap-2 hover:bg-white hover:bg-opacity-10 p-2 rounded-lg transition">
                        <div class="w-10 h-10 bg-teal-400 rounded-full flex items-center justify-center font-bold text-teal-900">
                            A
                        </div>
                        <span class="font-semibold">Administrador</span>
                        <i class="fas fa-chevron-down text-sm"></i>
                    </button>
                    <div id="admin-perfil-menu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-2 z-50">
                        <a href="logout.php" class="block px-4 py-2 text-red-600 hover:bg-red-50">
                            <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="bg-white border-b border-gray-200 shadow-sm">
    <div class="container mx-auto px-4">
        <nav class="flex gap-1">
            <button class="tab-btn active px-6 py-3 font-semibold text-teal-700 border-b-2 border-teal-700" data-section="dashboard">
                <i class="fas fa-chart-line mr-2"></i> Dashboard
            </button>
            <button class="tab-btn px-6 py-3 font-semibold text-gray-600 hover:text-teal-700 hover:bg-gray-50" data-section="donaciones">
                <i class="fas fa-box-open mr-2"></i> Donaciones
            </button>
            <button class="tab-btn px-6 py-3 font-semibold text-gray-600 hover:text-teal-700 hover:bg-gray-50" data-section="voluntarios">
                <i class="fas fa-users mr-2"></i> Voluntarios
            </button>
            <button class="tab-btn px-6 py-3 font-semibold text-gray-600 hover:text-teal-700 hover:bg-gray-50" data-section="personas">
                <i class="fas fa-address-book mr-2"></i> Personas
            </button>
        </nav>
    </div>
</div>

<main class="container mx-auto px-4 py-8">
    
    <section id="section-dashboard" class="admin-section">
        <div class="mb-6">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Estadísticas Generales</h2>
            <p class="text-gray-600">Resumen de la actividad de la ONG</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-box-open text-2xl text-blue-600"></i>
                    </div>
                    <span class="text-sm font-semibold text-green-600"><i class="fas fa-arrow-up mr-1"></i> 12%</span>
                </div>
                <h3 class="text-gray-600 text-sm mb-1">Total Donaciones</h3>
                <p id="stat-total-donaciones" class="text-3xl font-bold text-gray-800">-</p>
            </div>

            <div class="stat-card bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-2xl text-green-600"></i>
                    </div>
                    <span class="text-sm font-semibold text-green-600"><i class="fas fa-arrow-up mr-1"></i> 8%</span>
                </div>
                <h3 class="text-gray-600 text-sm mb-1">Donaciones Recibidas</h3>
                <p id="stat-donaciones-recibidas" class="text-3xl font-bold text-gray-800">-</p>
            </div>

            <div class="stat-card bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-2xl text-purple-600"></i>
                    </div>
                    <span class="text-sm font-semibold text-green-600"><i class="fas fa-arrow-up mr-1"></i> 15%</span>
                </div>
                <h3 class="text-gray-600 text-sm mb-1">Voluntarios Activos</h3>
                <p id="stat-voluntarios-activos" class="text-3xl font-bold text-gray-800">-</p>
            </div>

            <div class="stat-card bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-address-book text-2xl text-orange-600"></i>
                    </div>
                    <span class="text-sm font-semibold text-green-600"><i class="fas fa-arrow-up mr-1"></i> 20%</span>
                </div>
                <h3 class="text-gray-600 text-sm mb-1">Total Registrados</h3>
                <p id="stat-total-personas" class="text-3xl font-bold text-gray-800">-</p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fas fa-clock mr-2 text-teal-600"></i> Actividad Reciente</h3>
            <div id="actividad-reciente" class="space-y-3">
                <p class="text-gray-500 text-center py-4">Cargando actividad...</p>
            </div>
        </div>
    </section>

    <section id="section-donaciones" class="admin-section hidden">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Gestión de Donaciones</h2>
                <p class="text-gray-600">Administrar y actualizar estado de donaciones</p>
            </div>
            <div class="flex gap-3">
                <select id="filtro-estado-donacion" class="border border-gray-300 rounded-lg px-4 py-2">
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmada">Confirmada</option>
                    <option value="recogida">Recogida</option>
                    <option value="entregada">Entregada</option>
                    <option value="cancelada">Cancelada</option>
                </select>
                <button id="btn-refrescar-donaciones" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg">
                    <i class="fas fa-sync-alt mr-2"></i> Refrescar
                </button>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-md overflow-x-auto">
            <table class="admin-table w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="text-left">ID</th>
                        <th class="text-left">Donante</th>
                        <th class="text-left">Artículos</th>
                        <th class="text-left">Fecha</th>
                        <th class="text-left">Estado</th>
                        <th class="text-left">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-donaciones-body">
                    <tr><td colspan="6" class="text-center py-8 text-gray-500">Cargando donaciones...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section id="section-voluntarios" class="admin-section hidden">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Gestión de Voluntarios</h2>
                <p class="text-gray-600">Administrar voluntarios registrados</p>
            </div>
            <div class="flex gap-3">
                <select id="filtro-estado-voluntario" class="border border-gray-300 rounded-lg px-4 py-2">
                    <option value="">Todos los estados</option>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <button id="btn-refrescar-voluntarios" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg">
                    <i class="fas fa-sync-alt mr-2"></i> Refrescar
                </button>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-md overflow-x-auto">
            <table class="admin-table w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="text-left">ID</th>
                        <th class="text-left">Nombre</th>
                        <th class="text-left">Email</th>
                        <th class="text-left">Teléfono</th>
                        <th class="text-left">Disponibilidad</th>
                        <th class="text-left">Estado</th>
                        <th class="text-left">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla-voluntarios-body">
                    <tr><td colspan="7" class="text-center py-8 text-gray-500">Cargando voluntarios...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section id="section-personas" class="admin-section hidden">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Gestión de Personas</h2>
                <p class="text-gray-600">Todos los usuarios registrados</p>
            </div>
            <button id="btn-refrescar-personas" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-sync-alt mr-2"></i> Refrescar
            </button>
        </div>
        <div class="bg-white rounded-lg shadow-md overflow-x-auto">
            <table class="admin-table w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="text-left">ID</th>
                        <th class="text-left">Nombre</th>
                        <th class="text-left">Email</th>
                        <th class="text-left">Teléfono</th>
                        <th class="text-left">Ciudad</th>
                        <th class="text-left">Fecha Registro</th>
                        <th class="text-left">Estado</th>
                    </tr>
                </thead>
                <tbody id="tabla-personas-body">
                    <tr><td colspan="7" class="text-center py-8 text-gray-500">Cargando personas...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div id="modal-cambiar-estado" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-2xl font-bold text-teal-800">Cambiar Estado</h3>
            <button id="btn-cerrar-modal-estado" class="text-gray-500 hover:text-gray-700"><i class="fas fa-times text-2xl"></i></button>
        </div>
        <form id="formulario-cambiar-estado">
            <input type="hidden" id="modal-donacion-id">
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Nuevo Estado</label>
                <select id="modal-nuevo-estado" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmada">Confirmada</option>
                    <option value="recogida">Recogida</option>
                    <option value="entregada">Entregada</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-bold py-3 rounded-lg">
                <i class="fas fa-save mr-2"></i> Guardar Cambios
            </button>
        </form>
    </div>
</div>

<script src="js/api.js"></script>
<script src="js/admin.js"></script>
</body>
</html>