<?php

declare(strict_types=1);

/**
 * Chat Completions 协议：关思考字段、正文提取、错误文案。
 * 运行：php tests/AiChatProtocolTest.php
 */

require dirname(__DIR__) . '/src/nova/plugin/ai/AiChatProtocol.php';

use nova\plugin\ai\AiChatProtocol;

$fail = 0;
$check = static function (mixed $expected, mixed $actual, string $msg) use (&$fail): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$msg}\n  expected " . json_encode($expected, JSON_UNESCAPED_UNICODE)
            . "\n  actual   " . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n");
        $fail++;
        return;
    }
    echo "ok {$msg}\n";
};

$check(120, AiChatProtocol::clampTimeout(''), '超时缺省 120 秒');
$check(10, AiChatProtocol::clampTimeout(1), '超时下限 10 秒');
$check(600, AiChatProtocol::clampTimeout(900), '超时上限 600 秒');
$check('', AiChatProtocol::normalizeTemperature(''), '温度留空表示不覆盖');
$check('1', AiChatProtocol::normalizeTemperature('1.0'), '温度 1 保留给 Kimi');
$check('', AiChatProtocol::normalizeTemperature('3'), '超出范围的温度丢掉');
$check(0.7, AiChatProtocol::temperature('', 0.7), '未设置温度时用调用方的值');
$check(1.0, AiChatProtocol::temperature('1', 0.2), '设置后的温度覆盖调用方');

$check(
    ['thinking' => ['type' => 'disabled']],
    AiChatProtocol::thinkFields('chatgpt', 'https://api.deepseek.com'),
    '接口地址是 DeepSeek 时按 DeepSeek 关思考'
);
$check(
    ['reasoning_effort' => 'minimal'],
    AiChatProtocol::thinkFields('chatgpt', 'https://api.openai.com'),
    'OpenAI 地址按 OpenAI 关思考'
);
$check(
    ['thinking' => ['type' => 'disabled']],
    AiChatProtocol::thinkFields('deepseek', 'https://proxy.example.test'),
    '地址认不出时按当前提供商关思考'
);
$check(
    [
        'chat_template_kwargs' => ['enable_thinking' => false],
        'reasoning' => ['enabled' => false],
    ],
    AiChatProtocol::thinkFields('custom', 'https://llm.example.test/v1'),
    '认不出的地址两种关思考写法都发'
);
$check('https://api.openai.com/v1', AiChatProtocol::apiRoot('https://api.openai.com'), 'OpenAI 地址补上 /v1');
$check('https://openrouter.ai/api/v1', AiChatProtocol::apiRoot('https://openrouter.ai/api'), 'OpenRouter 地址补上 /v1');
$check('https://api.deepseek.com', AiChatProtocol::apiRoot('https://api.deepseek.com'), 'DeepSeek 官方地址不补 /v1');
$check(
    'https://generativelanguage.googleapis.com/v1beta/openai',
    AiChatProtocol::apiRoot('https://generativelanguage.googleapis.com/v1beta/openai'),
    'Gemini 兼容地址不再补 /v1'
);
$check(
    'https://open.bigmodel.cn/api/paas/v4',
    AiChatProtocol::apiRoot('https://open.bigmodel.cn/api/paas/v4'),
    '智谱地址不再补 /v1'
);
$check(
    'https://api.siliconflow.cn/v1',
    AiChatProtocol::apiRoot('https://api.siliconflow.cn/v1'),
    '已经带 /v1 的地址不重复补'
);

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['message' => ['content' => [['text' => 'a'], ['text' => 'b']]]]],
]);
$check('a' . "\n" . 'b', $parsed['content'], '数组形式的 content 拼成正文');

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['message' => ['content' => '', 'reasoning_content' => '{"ok":true}']]],
]);
$check('{"ok":true}', $parsed['content'], '正文为空且 reasoning 像 JSON 时回落');

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['message' => ['content' => '', 'reasoning_content' => 'think']]],
]);
$check('AI 没有返回内容', $parsed['error'], '普通思考文本不当成回答');

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['message' => ['content' => "<think>先想想</think>\n\n回答"]]],
]);
$check('回答', $parsed['content'], '去掉包在 think 标签里的思考');

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['finish_reason' => 'length', 'message' => ['content' => '<think>想到一半']]],
]);
$check('回答被截断：输出长度上限不够', $parsed['error'], '思考写到一半被截断');

$parsed = AiChatProtocol::parseCompletion([
    'choices' => [['message' => [
        'content' => '',
        'tool_calls' => [['id' => '1', 'type' => 'function', 'function' => ['name' => 'x', 'arguments' => '{}']]],
    ]]],
]);
$check('', $parsed['error'], '只有工具调用时不算空回复');
$check(1, count($parsed['tool_calls']), '工具调用原样留下');

$check(
    'HTTP 429 Provider returned error: rate limited',
    AiChatProtocol::httpError(429, '{"error":{"message":"Provider returned error","metadata":{"raw":"rate limited"}}}'),
    'OpenRouter 的上游原话拼进错误'
);
$check('bad key', AiChatProtocol::parseCompletion(['error' => ['message' => 'bad key']])['error'], '没有 choices 时读 error.message');

exit($fail === 0 ? 0 : 1);
