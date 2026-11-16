<?php
/**
 * Cloud Firestore REST API Client for Kickstart Football Academy
 * Seamlessly interfaces PHP application with Firebase Cloud Firestore
 */
class FirestoreDB {
    private $projectId;
    private $apiKey;
    private $baseUrl;

    public function __construct() {
        $config = @include __DIR__ . '/firebase_web_config.php';
        if (!is_array($config)) {
            $config = [
                'apiKey' => 'AIzaSyDhX4GHkuch6oc9CLEZccLshelKyshAUM8',
                'projectId' => 'kickstart-9a0c5'
            ];
        }
        $this->projectId = $config['projectId'] ?? 'kickstart-9a0c5';
        $this->apiKey = $config['apiKey'] ?? '';
        $this->baseUrl = "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents";
    }

    public static function documentToAssoc($doc) {
        if (!$doc || !isset($doc['fields'])) {
            return null;
        }
        $row = ['id' => basename($doc['name'] ?? '')];
        foreach ($doc['fields'] as $key => $typeVal) {
            if (isset($typeVal['stringValue'])) {
                $row[$key] = $typeVal['stringValue'];
            } elseif (isset($typeVal['integerValue'])) {
                $row[$key] = (int)$typeVal['integerValue'];
            } elseif (isset($typeVal['doubleValue'])) {
                $row[$key] = (float)$typeVal['doubleValue'];
            } elseif (isset($typeVal['booleanValue'])) {
                $row[$key] = (bool)$typeVal['booleanValue'];
            } elseif (isset($typeVal['nullValue'])) {
                $row[$key] = null;
            } else {
                $row[$key] = reset($typeVal);
            }
        }
        return $row;
    }

    public function getDocument($collection, $documentId) {
        $url = "{$this->baseUrl}/{$collection}/{$documentId}?key={$this->apiKey}";
        return $this->request('GET', $url);
    }

    public function listDocuments($collection, $pageSize = 100) {
        $url = "{$this->baseUrl}/{$collection}?pageSize={$pageSize}&key={$this->apiKey}";
        return $this->request('GET', $url);
    }

    public function setDocument($collection, $documentId, array $data) {
        $url = "{$this->baseUrl}/{$collection}/{$documentId}?key={$this->apiKey}";
        $body = [
            'fields' => $this->formatFields($data)
        ];
        return $this->request('PATCH', $url, $body);
    }

    public function deleteDocument($collection, $documentId) {
        $url = "{$this->baseUrl}/{$collection}/{$documentId}?key={$this->apiKey}";
        return $this->request('DELETE', $url);
    }

    public function findUserByIdentifier($identifier) {
        $identifier = trim($identifier);
        $res = $this->listDocuments('users', 100);
        $docs = $res['data']['documents'] ?? [];
        foreach ($docs as $d) {
            $user = self::documentToAssoc($d);
            if (!$user) continue;
            if (strcasecmp($user['username'] ?? '', $identifier) === 0 || strcasecmp($user['email'] ?? '', $identifier) === 0) {
                return $user;
            }
        }
        return null;
    }

    public function getAllUsers() {
        $res = $this->listDocuments('users', 100);
        $docs = $res['data']['documents'] ?? [];
        $users = [];
        foreach ($docs as $d) {
            $u = self::documentToAssoc($d);
            if ($u) $users[] = $u;
        }
        return $users;
    }

    public function getAllLessons() {
        $res = $this->listDocuments('lessons', 100);
        $docs = $res['data']['documents'] ?? [];
        $lessons = [];
        foreach ($docs as $d) {
            $l = self::documentToAssoc($d);
            if ($l) $lessons[] = $l;
        }
        usort($lessons, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        return $lessons;
    }

    public function getAllDrills() {
        $res = $this->listDocuments('drills', 100);
        $docs = $res['data']['documents'] ?? [];
        $drills = [];
        foreach ($docs as $d) {
            $dr = self::documentToAssoc($d);
            if ($dr) $drills[] = $dr;
        }
        usort($drills, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        return $drills;
    }

    public function getDirectMessages($user1, $user2, $limit = 100) {
        $res = $this->listDocuments('messages', $limit);
        $docs = $res['data']['documents'] ?? [];
        $msgs = [];
        $u1 = (int)$user1;
        $u2 = (int)$user2;
        foreach ($docs as $d) {
            $m = self::documentToAssoc($d);
            if (!$m) continue;
            $sId = (int)($m['sender_id'] ?? 0);
            $rId = (int)($m['receiver_id'] ?? 0);
            if (($sId === $u1 && $rId === $u2) || ($sId === $u2 && $rId === $u1)) {
                $msgs[] = $m;
            }
        }
        usort($msgs, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        return $msgs;
    }

    public function getGroupMessages($groupId, $limit = 100) {
        $res = $this->listDocuments('chat_group_messages', $limit);
        $docs = $res['data']['documents'] ?? [];
        $msgs = [];
        $gId = (int)$groupId;
        foreach ($docs as $d) {
            $m = self::documentToAssoc($d);
            if (!$m) continue;
            if ((int)($m['group_id'] ?? 0) === $gId) {
                $msgs[] = $m;
            }
        }
        usort($msgs, function($a, $b) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });
        return $msgs;
    }

    public function getAllGroups() {
        $res = $this->listDocuments('chat_groups', 100);
        $docs = $res['data']['documents'] ?? [];
        $groups = [];
        foreach ($docs as $d) {
            $g = self::documentToAssoc($d);
            if ($g) $groups[] = $g;
        }
        return $groups;
    }

    private function formatFields(array $data) {
        $fields = [];
        foreach ($data as $k => $v) {
            if (is_null($v)) {
                $fields[$k] = ['nullValue' => null];
            } elseif (is_bool($v)) {
                $fields[$k] = ['booleanValue' => $v];
            } elseif (is_int($v) || (is_string($v) && ctype_digit($v) && strlen($v) < 15 && $v[0] !== '0')) {
                $fields[$k] = ['integerValue' => (string)$v];
            } elseif (is_float($v) || (is_numeric($v) && strpos((string)$v, '.') !== false)) {
                $fields[$k] = ['doubleValue' => (float)$v];
            } else {
                $fields[$k] = ['stringValue' => (string)$v];
            }
        }
        return $fields;
    }

    private function request($method, $url, $body = null) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [
            'code' => $code,
            'data' => json_decode($res, true)
        ];
    }
}
