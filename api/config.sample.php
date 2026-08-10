<?php
/**
 * このファイルを config.php にコピーし、さくらの値を記入してください。
 *
 * コピー例（サーバー上）:
 *   cp config.sample.php config.php
 *
 * 値の確認場所（さくらコントロールパネル）:
 *   データベースの設定 → ホスト名 / データベース名 / ユーザー名 / パスワード
 *   メール → 通知の送信元・宛先に使うアドレス
 */

return [
  // 例: mysql80.db.sakura.ne.jp （同一サーバー内からでもこのホスト名を使う）
  'db_host' => 'mysqlXX.db.sakura.ne.jp',
  'db_name' => 'あなたのアカウント名_zexter',
  'db_user' => 'あなたのアカウント名',
  'db_pass' => 'データベースのパスワード',
  'db_charset' => 'utf8mb4',

  // お問い合わせ通知メール
  'mail_to' => 'info@zexter.co.jp',
  'mail_from' => 'noreply@あなたのドメイン',
  'mail_from_name' => '株式会社ZEXTER サイト',
  'mail_subject' => '【お問い合わせ】サイトからの送信',

  // true にすると DB 保存後にメールも送信します
  'send_mail' => true,
];
