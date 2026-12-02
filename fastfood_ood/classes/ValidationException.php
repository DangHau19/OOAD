<?php
/**
 * Lỗi do dữ liệu người dùng nhập (thiếu, sai định dạng, trùng...).
 * Mang theo tên trường để giao diện đánh dấu đúng ô nhập bị lỗi.
 */
class ValidationException extends InvalidArgumentException
{
    public function __construct(string $message, private ?string $field = null)
    {
        parent::__construct($message);
    }

    public function getField(): ?string
    {
        return $this->field;
    }
}
