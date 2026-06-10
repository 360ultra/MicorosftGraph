<!DOCTYPE html>
<html>
<head>
    <title>Blade Test</title>
</head>
<body>
    <h1>Blade Engine Test</h1>
    <p>Current time: {{ now() }}</p>
    <p>PHP version: {{ phpversion() }}</p>
    <p>Laravel version: {{ app()->version() }}</p>
    
    @if(true)
        <p>Blade if statement is working!</p>
    @endif
    
    @for($i = 1; $i <= 3; $i++)
        <p>Loop iteration {{ $i }}</p>
    @endfor
</body>
</html> 