<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('academics.subjects.concentration-subjects.edit', $r->id),
        'variant' => 'primary',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('academics.subjects.concentration-subjects.confirm-delete', $r->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />