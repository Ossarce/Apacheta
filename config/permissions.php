<?php

// Catálogo de permisos: todo lo que el código sabe verificar. Los roles se arman combinándolos
// desde el panel (/admin/roles), así que un rol nuevo (p.ej. "blogger") no requiere tocar código.
// El superusuario (User::ROLE_SUPERUSER) los tiene todos por bypass en User::hasPermission.
return [
    'groups' => [
        'Panel de administración' => [
            'usuarios.gestionar' => 'Ver usuarios y cambiar sus roles',
            'roles.gestionar' => 'Crear, editar y eliminar roles y sus permisos',
            'comentarios.gestionar' => 'Revisar comentarios, enviarlos a la papelera y restaurarlos',
            'etiquetas-blog.gestionar' => 'Renombrar, fusionar y eliminar etiquetas del blog',
            'catalogos.gestionar' => 'Gestionar tipos de escalada, grados y sistemas de graduación',
            'actividad.ver' => 'Ver la actividad global del sitio',
        ],
        // Fuera del panel: un rol solo con estos (p.ej. "blogger") escribe en /blog sin entrar a /admin
        'Blog' => [
            'blog.escribir' => 'Escribir artículos y editar o eliminar los propios',
            'blog.editar-todos' => 'Editar o eliminar artículos de cualquier autor',
        ],
        'Moderación' => [
            'moderacion.gestionar' => 'Atender reportes, papelera y reversiones del área de Moderación (incluye eliminar artículos del blog reportados)',
        ],
    ],
    // Nota bajo cada grupo en el diálogo de roles (admin/roles)
    'group_hints' => [
        'Panel de administración' => 'Cualquiera de estos da acceso al panel de administración.',
        'Blog' => 'Fuera del panel: escribir en el blog. Un rol solo con estos no entra a Administración.',
        'Moderación' => 'Área de moderación: reportes y papelera.',
    ],
];
