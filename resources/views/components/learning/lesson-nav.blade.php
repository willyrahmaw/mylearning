@props([
    'course' => null,
    'currentLesson' => null,
    'progressMap' => [],
    'previewMode' => false,
])
@include('components.lesson-nav', [
    'course' => $course,
    'currentLesson' => $currentLesson,
    'progressMap' => $progressMap,
    'previewMode' => $previewMode,
])
