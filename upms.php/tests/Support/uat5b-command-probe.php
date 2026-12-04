<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../../vendor/autoload.php';
$i=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$env=realpath($i['envPath']);$root=realpath(dirname(__DIR__,3).'/tmp/php-runtime');
if(!$env||!str_starts_with($env,$root.DIRECTORY_SEPARATOR))throw new RuntimeException('LOCAL_PROBE_REQUIRED');
$app=require __DIR__.'/../../bootstrap/app.php';$app->useEnvironmentPath(dirname($env));$app->loadEnvironmentFrom(basename($env));$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db=$app->make(App\Upms\Database::class);App\Upms\MoneySchema::assertIsolated($db->pdo());
try{$identity=$app->make(App\Upms\Identity::class);$session=$identity->session($i['token']);$body=(object)$i['body'];$commands=$app->make(App\Upms\BusinessCommand::class);
 $result=$commands->run($session,$i['key'],'money.create',$body,fn($user)=>App\Upms\MoneyAccountCreation::create($db,$body,$user,$i['key'],$session['hash']));
 echo json_encode(['passed'=>true,'result'=>$result]);
}catch(Throwable $e){echo json_encode(['failed'=>true,'exception'=>get_class($e),'code'=>$e->getCode()]);}
