<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('academics.subjects.groups.edit', $g->id),
        'variant' => 'primary',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('academics.subjects.groups.confirm-delete', $g->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />