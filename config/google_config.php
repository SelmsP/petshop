<?php
require_once __DIR__ . '/../vendor/autoload.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getGoogleClient() {
    $clientID = '1045236357747-9rlk1o19h82vqgs9a4gb9t0abdccm3tv.apps.googleusercontent.com';
    $clientSecret = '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';
    $redirectUri = 'http://localhost/petshop/login.php'; 


    $client = new Google_Client();
    $client->setClientId($clientID);
    $client->setClientSecret($clientSecret);
    $client->setRedirectUri($redirectUri);
    $client->addScope("email");
    $client->addScope("profile");
    $client->setAccessType('offline');
    $client->setPrompt('consent');
    
    return $client;
}
?> 