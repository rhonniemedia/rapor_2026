<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('academics.outcomes.cocurriculars.edit', $row->id),
        'variant' => 'primary',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('academics.outcomes.cocurriculars.confirm-delete', $row->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />