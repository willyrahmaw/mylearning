@props([
    'name' => 'content_text',
    'jsonName' => 'content_json',
    'value' => '',
    'jsonValue' => null,
    'subjectContext' => 'general',
    'label' => 'Studio Konten Pembelajaran Terpadu (Matematika, Fisika, Kimia & Aksara Jawa)',
    'rows' => 10,
    'compact' => false,
])
@include('components.content-editor', [
    'name' => $name,
    'jsonName' => $jsonName,
    'value' => $value,
    'jsonValue' => $jsonValue,
    'subjectContext' => $subjectContext,
    'label' => $label,
    'rows' => $rows,
    'compact' => $compact,
])
