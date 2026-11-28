<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('academics.extracurriculars.edit', $e->id),
        'variant' => 'primary',
    ],
    [
        'label'   => $e->isActive() ? 'Arsipkan' : 'Aktifkan',
        'icon'    => $e->isActive() ? 'archive' : 'archive-restore',
        'url'     => route('academics.extracurriculars.toggle-status', $e->id),
        'method'  => 'patch',
        'target'  => '#extracurriculars-container',
        'swap'    => 'outerHTML',
        'variant' => 'warning',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('academics.extracurriculars.confirm-delete', $e->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />