<?php  
// Telegram Bot - Phone Info Bot with Channel Verification
  
ini_set('display_errors', 1);  
ini_set('display_startup_errors', 1);  
error_reporting(E_ALL);  

// Bot Configuration  
$botToken = '8125078317:AAHeDE14eG4K8m9Sl_bSp2J8yFr37X-ErXU';  
$ownerId = 6171170326;  
$ownerUsername = '@JEHRELA_PAPA';  
$developer2 = '@JEHRELA_PAPA';  

// Channel Configuration - 1 CHANNEL REQUIRED FOR ACCESS
$CHANNEL_ID = '-1003742200553';  // MAIN CHANNEL ID (SAHI HAI)
$CHANNEL_LINK = 'https://t.me/+xh6dCJU5DgxmMDJl';  // YOUR CHANNEL LINK
$CHANNEL_NAME = 'MAIN CHANNEL';
  
// File paths  
$USERS_FILE = __DIR__ . "/users.json";  
$CHANNEL_VERIFIED_FILE = __DIR__ . "/channel_verified.json";

if (!file_exists($USERS_FILE)) {  
    file_put_contents($USERS_FILE, '{}');  
}  
if (!file_exists($CHANNEL_VERIFIED_FILE)) {  
    file_put_contents($CHANNEL_VERIFIED_FILE, '{}');  
}  

// ========== WORKING XTHRLEN API ==========
$APIS = [  
    'phone' => [  
        'name' => '📞 Phone API',  
        'endpoint' => 'https://xthrlen-lookup-api.vercel.app/api/public/lookup.js?type=number&q=',  
        'param' => 'number',  
        'api_key' => null,  
        'placeholder' => '10 digit number'  
    ]  
];  

// Welcome Text  
$WELCOME_TEXT  = "╔═════════════════════╗\n"  
                . " 🔥⚠️ WELCOME TO PHONE INFO BOT ⚠️🔥 \n"  
                . "╠═════════════════════╣\n"  
                . "║ Developer ➜ @JEHRELA_PAPA\n"  
                . "║ Developer ➜ @JEHRELA_PAPA\n"  
                . "╚═════════════════════╝";  

// ---------- Helper Functions ----------  
function tg($method, $params) {  
    global $botToken;  
    $url = "https://api.telegram.org/bot{$botToken}/{$method}";  
    $ch = curl_init($url);  
    curl_setopt_array($ch, [  
        CURLOPT_RETURNTRANSFER => true,  
        CURLOPT_POST => true,  
        CURLOPT_POSTFIELDS => $params,  
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15
    ]);  
    $res = curl_exec($ch);  
    curl_close($ch);  
    return json_decode($res, true);  
}  

function mainKeyboard() {  
    $keyboard = [  
        'keyboard' => [  
            [ ['text' => '📞 Phone API'] ]  
        ],  
        'resize_keyboard' => true  
    ];  
    return json_encode($keyboard);  
}  

function getUserDisplayName($from) {  
    $name = $from['first_name'] ?? '';  
    if (!empty($from['last_name'])) $name .= ' ' . $from['last_name'];  
    if (empty($name) && !empty($from['username'])) $name = '@' . $from['username'];  
    return $name ?: 'Unknown';  
}  

function load_json($file, $default = []) {  
    if (!file_exists($file)) return $default;  
    $data = @file_get_contents($file);  
    return json_decode($data, true) ?: $default;  
}  

function save_json($file, $data) {  
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));  
}  

function saveUser($from) {  
    global $USERS_FILE;  
    $users = load_json($USERS_FILE, []);  
    $uid = $from['id'];  
    if (!isset($users[$uid])) {  
        $users[$uid] = [  
            'id' => $uid,  
            'username' => $from['username'] ?? '',  
            'name' => getUserDisplayName($from),  
            'joined' => date('Y-m-d H:i:s')  
        ];  
        save_json($USERS_FILE, $users);  
    }  
    return $users;  
}  

// ========== CHANNEL VERIFICATION FUNCTIONS ==========

function checkChannelMembership($user_id) {
    global $botToken, $CHANNEL_ID;
    
    $url = "https://api.telegram.org/bot{$botToken}/getChatMember?chat_id={$CHANNEL_ID}&user_id={$user_id}";
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 10
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode != 200) {
        // Bot might not be admin in channel
        error_log("Channel check failed for user {$user_id}: HTTP {$httpCode}");
        return false;
    }
    
    $data = json_decode($response, true);
    if (isset($data['result']['status'])) {
        $status = $data['result']['status'];
        $allowed = ['member', 'creator', 'administrator'];
        if (in_array($status, $allowed)) {
            return true;
        }
    }
    return false;
}

function isChannelVerified($user_id) {
    global $CHANNEL_VERIFIED_FILE;
    $verified = load_json($CHANNEL_VERIFIED_FILE, []);
    return isset($verified[$user_id]) && $verified[$user_id] === true;
}

function markChannelVerified($user_id) {
    global $CHANNEL_VERIFIED_FILE;
    $verified = load_json($CHANNEL_VERIFIED_FILE, []);
    $verified[$user_id] = true;
    save_json($CHANNEL_VERIFIED_FILE, $verified);
}

function sendChannelJoinRequired($chatId, $messageId = null) {
    global $CHANNEL_LINK, $CHANNEL_NAME;
    
    $keyboard = [
        'inline_keyboard' => [
            [ ['text' => "🔐 JOIN {$CHANNEL_NAME}", 'url' => $CHANNEL_LINK] ],
            [ ['text' => '✅ I HAVE JOINED', 'callback_data' => 'verify_channel'] ]
        ]
    ];
    
    $message = "⚠️ *CHANNEL JOIN REQUIRED* ⚠️\n\n"
             . "Bot use karne ke liye aapko hamara channel join karna hoga!\n\n"
             . "📢 *Channel:* {$CHANNEL_NAME}\n\n"
             . "👇 *Steps:*\n"
             . "1️⃣ Neeche diye gaye 'JOIN CHANNEL' button par click karein\n"
             . "2️⃣ Channel join karein\n"
             . "3️⃣ Join karne ke baad 'I HAVE JOINED' button par click karein\n\n"
             . "⚠️ *Note:* Channel se leave karne par bot access automatically band ho jayega!";
    
    $replyMarkup = json_encode($keyboard);
    
    if ($messageId) {
        tg('editMessageText', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $message,
            'parse_mode' => 'Markdown',
            'reply_markup' => $replyMarkup
        ]);
    } else {
        tg('sendMessage', [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown',
            'reply_markup' => $replyMarkup
        ]);
    }
}

// ========== END CHANNEL VERIFICATION ==========

// ========== PARSE API RESPONSE ==========
function parseAPIResponse($response, $api_key = '') {
    $result = [
        'status' => 'error',
        'message' => '❌ NO DATA FOUND',
        'data' => null
    ];
    
    $decoded = json_decode($response, true);
    
    if ($decoded) {
        if ($api_key == 'phone') {
            if (isset($decoded['credit'])) {
                unset($decoded['credit']);
            }
            
            $hasData = false;
            $cleanData = [];
            
            foreach ($decoded as $key => $value) {
                if (is_numeric($key) && is_array($value)) {
                    $hasData = true;
                    if (!in_array($value, $cleanData)) {
                        $cleanData[] = $value;
                    }
                }
            }
            
            if ($hasData) {
                $result['status'] = 'success';
                $result['data'] = !empty($cleanData) ? $cleanData[0] : $decoded;
                return $result;
            }
            
            if (isset($decoded['mobile']) || isset($decoded['name'])) {
                $result['status'] = 'success';
                $result['data'] = $decoded;
                return $result;
            }
        }
    }
    
    return $result;
}

function replaceCreditFields($data) {
    if (is_array($data)) {
        if (isset($data['copyright'])) unset($data['copyright']);
        if (isset($data['developer'])) unset($data['developer']);
        if (isset($data['credit'])) unset($data['credit']);
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = replaceCreditFields($value);
            }
        }
    }
    return $data;
}

function formatAPIResponse($api_key, $input, $response) {  
    global $ownerUsername, $developer2;  
    
    $parsed = parseAPIResponse($response, $api_key);
    
    $jsonResponse = [];
    $jsonResponse['credits'] = [
        'credit' => $ownerUsername,
        'developer' => $developer2
    ];
    
    if ($parsed['status'] == 'success' && $parsed['data'] !== null) {
        $jsonResponse['status'] = 'success';
        $jsonResponse['message'] = 'Data found successfully';
        
        $cleanedData = replaceCreditFields($parsed['data']);
        
        if ($api_key == 'phone') {
            $formattedData = [];
            
            if (isset($cleanedData[0]) && is_array($cleanedData[0])) {
                $cleanedData = $cleanedData[0];
            }
            
            $fieldMapping = [
                'mobile' => '📱 Mobile Number',
                'name' => '👤 Name',
                'father_name' => '👨 Father Name',
                'father name' => '👨 Father Name',
                'address' => '📍 Address',
                'circle/sim' => '📡 SIM Circle',
                'circle_sim' => '📡 SIM Circle',
                'id_number' => '🆔 ID Number',
                'id number' => '🆔 ID Number',
                'alternative_mobile' => '📞 Alternative Number',
                'alternative mobile' => '📞 Alternative Number',
                'email' => '📧 Email',
                'mail' => '📧 Email',
                'data_id' => '📊 Data ID',
                'city' => '🏙️ City',
                'state' => '🗺️ State',
                'zip' => '📮 Zip Code',
                'district' => '🏛️ District',
                'country' => '🌍 Country'
            ];
            
            foreach ($cleanedData as $key => $value) {
                if ($value !== null && $value !== 'null' && $value !== '' && $value !== 'N/A') {
                    $displayKey = isset($fieldMapping[$key]) ? $fieldMapping[$key] : ucfirst(str_replace('_', ' ', $key));
                    $formattedData[$displayKey] = $value;
                }
            }
            
            if (empty($formattedData) && !empty($cleanedData)) {
                $formattedData = $cleanedData;
            }
            
            $jsonResponse['data'] = $formattedData;
        } else {
            $jsonResponse['data'] = $cleanedData;
        }
    } else {
        $jsonResponse['status'] = 'error';
        $jsonResponse['message'] = '❌ NO DATA FOUND';
        $jsonResponse['suggestion'] = 'dusra number try karo bro 🥺';
    }
    
    return $jsonResponse;
}  

function callAPI($api_key, $input) {  
    global $APIS;  
    
    $api = $APIS[$api_key];  
    $url = $api['endpoint'] . urlencode($input);  
      
    $ch = curl_init($url);  
    curl_setopt_array($ch, [  
        CURLOPT_RETURNTRANSFER => true,  
        CURLOPT_FOLLOWLOCATION => true,  
        CURLOPT_SSL_VERIFYPEER => false,  
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
    ]);  
      
    $response = curl_exec($ch);  
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);  
    curl_close($ch);  
      
    if ($response === false || $httpCode != 200) {  
        return false;  
    }
      
    return $response;  
}  

function sendMessageWithAutoDelete($chatId, $text, $parseMode = 'Markdown', $replyMarkup = null, $deleteAfter = 10) {
    $result = tg('sendMessage', [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => $parseMode,
        'disable_web_page_preview' => true,
        'reply_markup' => $replyMarkup
    ]);
    
    if ($result && isset($result['result']['message_id'])) {
        $messageId = $result['result']['message_id'];
        
        for ($i = $deleteAfter; $i > 0; $i--) {
            $updatedText = $text . "\n\n━━━━━━━━━━━━━━━━━━━━━\n"
                         . "⏰ *Auto-delete in:* `{$i}` seconds\n"
                         . "━━━━━━━━━━━━━━━━━━━━━";
            
            tg('editMessageText', [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $updatedText,
                'parse_mode' => $parseMode,
                'reply_markup' => $replyMarkup
            ]);
            sleep(1);
        }
        
        tg('deleteMessage', [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ]);
        
        return $messageId;
    }
    return false;
}

function processAPI($chatId, $api_key, $input, $from) {  
    $user_id = $from['id'] ?? 0;  
    saveUser($from);
    
    if (!isChannelVerified($user_id)) {
        sendChannelJoinRequired($chatId);
        return;
    }
    
    if (!checkChannelMembership($user_id)) {
        sendChannelJoinRequired($chatId);
        return;
    }
    
    $loadingMsg = tg('sendMessage', [
        'chat_id' => $chatId,
        'text' => "🔍 *FETCHING NUMBER DETAILS* 🔍\n\n"
                 . "┌─────────────────────────┐\n"
                 . "│                         │\n"
                 . "│        🔄               │\n"
                 . "│    *SEARCHING...*       │\n"
                 . "│                         │\n"
                 . "│   📞 Number: `{$input}`  │\n"
                 . "│                         │\n"
                 . "│   ⏳ Connecting to API    │\n"
                 . "│   🔎 Fetching details    │\n"
                 . "│   📊 Processing data     │\n"
                 . "│                         │\n"
                 . "│   ✨ *Please wait...*    │\n"
                 . "│                         │\n"
                 . "└─────────────────────────┘\n\n"
                 . "⚡ *Fetching from server...*",
        'parse_mode' => 'Markdown'
    ]);
    
    sleep(2);
    
    $result = callAPI($api_key, $input);  
    
    if (isset($loadingMsg['result']['message_id'])) {
        tg('deleteMessage', [
            'chat_id' => $chatId,
            'message_id' => $loadingMsg['result']['message_id']
        ]);
    }
    
    if ($result === false) {  
        $errorResponse = [
            'credits' => [
                'credit' => $GLOBALS['ownerUsername'],
                'developer' => $GLOBALS['developer2']
            ],
            'status' => 'error',
            'message' => 'API not responding or invalid input'
        ];
        
        $formattedResponse = "```json\n" . json_encode($errorResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n```";
        sendMessageWithAutoDelete($chatId, $formattedResponse, 'Markdown', null, 10);
    } else {  
        $responseData = formatAPIResponse($api_key, $input, $result);
        $formattedResponse = "```json\n" . json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n```";
        
        sendMessageWithAutoDelete($chatId, $formattedResponse, 'Markdown', json_encode([
            'inline_keyboard' => [
                [['text' => '🔙 Back to Menu', 'callback_data' => 'back_to_menu']]
            ]
        ]), 10);
    }  
}  

function sendWelcome($chat, $from) {  
    $user_id = $from['id'];
    
    if (!isChannelVerified($user_id)) {
        sendChannelJoinRequired($chat);
        return;
    }
    
    if (!checkChannelMembership($user_id)) {
        sendChannelJoinRequired($chat);
        return;
    }
    
    $caption = $WELCOME_TEXT . "\n\n👇 Neeche diye gaye button par click karein:";  

    tg('sendMessage', [  
        'chat_id' => $chat,  
        'text' => $caption,  
        'parse_mode' => 'Markdown',  
        'reply_markup' => mainKeyboard()  
    ]);  
}  

function backToMenu($chatId, $messageId) {
    global $WELCOME_TEXT;
    
    $caption = $WELCOME_TEXT . "\n\n👇 Neeche diye gaye button par click karein:";
    
    tg('editMessageText', [
        'chat_id' => $chatId,
        'message_id' => $messageId,
        'text' => $caption,
        'parse_mode' => 'Markdown',
        'reply_markup' => mainKeyboard()
    ]);
}

function handleCallbackQuery($callback) {  
    $data = $callback['data'];  
    $chatId = $callback['message']['chat']['id'];  
    $userId = $callback['from']['id'];  
    $messageId = $callback['message']['message_id'];  
    
    if ($data == 'verify_channel') {
        if (checkChannelMembership($userId)) {
            markChannelVerified($userId);
            
            tg('answerCallbackQuery', [
                'callback_query_id' => $callback['id'],
                'text' => "🎉 Channel verified successfully! Now you can use the bot.",
                'show_alert' => true
            ]);
            
            tg('deleteMessage', [
                'chat_id' => $chatId,
                'message_id' => $messageId
            ]);
            
            sendWelcome($chatId, ['id' => $userId]);
        } else {
            tg('answerCallbackQuery', [
                'callback_query_id' => $callback['id'],
                'text' => "❌ Verification failed! Please join the channel first.",
                'show_alert' => true
            ]);
            
            sendChannelJoinRequired($chatId, $messageId);
        }
    }
    elseif ($data == 'back_to_menu') {
        backToMenu($chatId, $messageId);
        tg('answerCallbackQuery', ['callback_query_id' => $callback['id']]);
    }  
}  

// ---------- Main ----------  
$content = file_get_contents('php://input');  
$update = json_decode($content, true);  
  
if (!$update) {  
    http_response_code(200);  
    exit;  
}  
  
if (!empty($update['callback_query'])) {  
    handleCallbackQuery($update['callback_query']);  
    http_response_code(200);  
    exit;  
}  
  
if (!empty($update['message'])) {  
    $msg = $update['message'];  
    $chat = $msg['chat']['id'];  
    $from = $msg['from'] ?? [];  
    $text = trim($msg['text'] ?? '');  
  
    saveUser($from);
  
    if ($text == '/start' || strtolower($text) == 'start' || strtolower($text) == 'back') {  
        sendWelcome($chat, $from);  
        exit;  
    }  
  
    if ($text == '📞 Phone API') {
        $users = load_json($USERS_FILE, []);  
        $users[$from['id']]['selected_api'] = 'phone';  
        save_json($USERS_FILE, $users);  
          
        tg('sendMessage', [  
            'chat_id' => $chat,  
            'text' => "✅ Phone API selected!\n\nKripya 10 digit number enter karein:",  
            'reply_markup' => mainKeyboard()  
        ]);
    }  
    else {  
        $users = load_json($USERS_FILE, []);  
        if (isset($users[$from['id']]['selected_api']) && !empty($text)) {  
            $api_key = $users[$from['id']]['selected_api'];  
            
            if ($api_key == 'phone' && preg_match('/^[0-9]{10}$/', $text)) {  
                processAPI($chat, $api_key, $text, $from);  
                unset($users[$from['id']]['selected_api']);  
                save_json($USERS_FILE, $users);  
            } else {  
                tg('sendMessage', [  
                    'chat_id' => $chat,  
                    'text' => "❌ Invalid 10 digit number! Please enter correct number:",  
                    'reply_markup' => mainKeyboard()  
                ]);  
            }  
        } else {
            tg('sendMessage', [
                'chat_id' => $chat,
                'text' => "⚠️ Pehle Phone API select karein!",
                'reply_markup' => mainKeyboard()
            ]);
        }
    }  
}  

http_response_code(200);  
?>