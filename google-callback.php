<?php
session_start();
include 'db.php';

require_once 'google-config.php';
if (isset($_GET['code'])) {
    $code = $_GET['code'];

    $token_url = "https://oauth2.googleapis.com/token";
    $post_data = [
        'code'          => $code,
        'client_id'     => $client_id,
        'client_secret' => $client_secret,
        'redirect_uri'  => $redirect_uri,
        'grant_type'    => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $user_info_url = "https://www.googleapis.com/oauth2/v2/userinfo?access_token=" . $token_data['access_token'];
        $user_info = json_decode(file_get_contents($user_info_url), true);

        $google_email = $user_info['email'] ?? '';
        $google_name  = $user_info['name'] ?? 'Google User';

        if (!empty($google_email)) {
            $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->bind_param("s", $google_email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
            } else {
                $insert = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, '')");
                $insert->bind_param("ss", $google_name, $google_email);
                $insert->execute();
                
                $_SESSION['user_id']   = $insert->insert_id;
                $_SESSION['user_name'] = $google_name;
                $insert->close();
            }

            $_SESSION['is_guest'] = false;

            header("Location: dashboard.php");
            exit();
        }
    }
}

header("Location: login.php");
exit();
?>