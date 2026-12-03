{{-- File: resources/views/pages/academics/relations/curriculum/_actions.blade.php --}}
{{-- Default x-ui.action-menu: method=get, target=#modal-container, swap=innerHTML (cocok untuk Edit & Hapus). --}}
{{-- Status aktif/arsip tidak punya aksi sendiri: diubah lewat field Status di form Edit. --}}
<x-ui.action-menu :actions="[
    [
        'label'   => 'Edit',
        'icon'    => 'pencil',
        'url'     => route('rapor.curricula.edit', $c->id),
        'variant' => 'primary',
    ],
    [
        'label'   => 'Hapus',
        'icon'    => 'trash-2',
        'url'     => route('rapor.curricula.confirm-delete', $c->id),
        'variant' => 'danger',
        'divider' => true,
    ],
]" />
