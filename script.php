#!/usr/bin/env php
<?php

class Log {
  public function __construct(private string $rawLog) {
    $this->rawLog = $rawLog;
  }

  public function toArray() : array
  {
    return explode("\n",$this->rawLog);
  }
}
$log = new Log(file_get_contents('php://stdin'));


if(!file_exists('db.sqlite')) {
  touch('db.sqlite');
  $pdo = new PDO('sqlite:db.sqlite');
  $pdo->exec(<<<SQL
  CREATE TABLE entries (
    remote_ip TEXT,
    request_line TEXT,
    status_code TEXT,
    response_size INTEGER,
    referer TEXT,
    user_agent TEXT,
    request_time INTEGER
  );
  SQL);
}

foreach( $log->toArray() as $entry) {
  

  preg_match("#^(?<remote_ip>[^ ]+) -.*\[(?<time>[^\]]+)\] \"(?<request>[^\"]+)\" (?<status_code>[0-9]{3}) (?<response_size>[0-9]*) \"(?<referer>[^\"]*)\" \"(?<user_agent>[^\"]*)\"#",$entry,$matches);
  
  printf('matches as "%s"'.PHP_EOL,var_export($matches,true));

  if(!empty($matches["time"])) {
    $remoteIp     = $matches["remote_ip"];
    $requestTime  = new DateTime($matches["time"]);
    $requestLine  = $matches["request"];
    $statusCode   = $matches["status_code"];
    $responseSize = $matches["response_size"];
    $referer	  = $matches["referer"];
    $userAgent    = $matches["user_agent"];

    (new PDO('sqlite:db.sqlite'))->exec(<<<SQL
    INSERT INTO entries VALUES(
      "{$remoteIp}",
      "{$requestLine}",
      "{$statusCode}",
      {$responseSize},
      "{$referer}",
      "{$userAgent}",
      {$requestTime->getTimestamp()}
    );
    SQL);

    printf(
      'writing "%s", "%s", "%s", "%d", "%s", "%s" and "%d"'.PHP_EOL,
      $remoteIp,
      $requestLine,
      $statusCode,
      $responseSize,
      $referer,
      $userAgent,
      $requestTime->getTimestamp()
    );
  }
}
