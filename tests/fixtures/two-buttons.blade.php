@include('seznam::components.button', [
    'href' => 'https://example.test/one',
    'variant' => 'red',
    'shape' => 'rect',
    'block' => false,
    'attributes' => $withClass,
])
@include('seznam::components.button', [
    'href' => null,
    'variant' => 'outline-black',
    'shape' => 'pill',
    'block' => true,
    'attributes' => $plain,
])
@include('seznam::components.icon', [
    'href' => null,
    'attributes' => $iconAttributes,
])
