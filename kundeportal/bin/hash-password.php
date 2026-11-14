<?php
declare(strict_types=1);

// Lokal terminalhjælp. Ingen config, database eller webadgang er nødvendig.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}

function terminalMode(array $arguments): string
{
    $process=proc_open(['stty',...$arguments],[0=>STDIN,1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if(!is_resource($process)){throw new RuntimeException('Terminalen kunne ikke indstilles.');}
    $output=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);
    if(proc_close($process)!==0){throw new RuntimeException('Terminalen kunne ikke indstilles sikkert.');}
    return trim($output);
}

function readPassword(string $prompt): string
{
    $mode=null;
    try{
        if(function_exists('stream_isatty')&&stream_isatty(STDIN)){$mode=terminalMode(['-g']);terminalMode(['-echo']);}
        fwrite(STDERR,$prompt);
        $line=fgets(STDIN);
        if($line===false){throw new RuntimeException('Ingen adgangskode modtaget.');}
        return rtrim($line,"\r\n");
    }finally{
        if($mode!==null){terminalMode([$mode]);}
        fwrite(STDERR,PHP_EOL);
    }
}

try{
    $password=readPassword('Vælg adgangskode (mindst 10 tegn, højst 72 bytes): ');
    if(preg_match('//u',$password)!==1||preg_match_all('/./us',$password)<10||strlen($password)>72){throw new RuntimeException('Brug mindst 10 tegn og højst 72 bytes.');}
    $confirmation=readPassword('Gentag adgangskoden: ');
    if(!hash_equals($password,$confirmation)){throw new RuntimeException('Adgangskoderne er ikke ens.');}
    $hash=password_hash($password,PASSWORD_DEFAULT);unset($password,$confirmation);
    fwrite(STDOUT,$hash.PHP_EOL);
}catch(Throwable $error){fwrite(STDERR,$error->getMessage().PHP_EOL);exit(1);}
