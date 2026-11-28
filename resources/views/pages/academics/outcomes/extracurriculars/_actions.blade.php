<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('academics.outcomes.extracurriculars.edit', $row->id),
        'variant' => 'primary',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('academics.outcomes.extracurriculars.confirm-delete', $row->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />