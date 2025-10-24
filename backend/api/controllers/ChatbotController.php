<?php
require_once __DIR__ . '/../models/ChatbotModel.php';

class ChatbotController {
    private $model;
    
    public function __construct($conn) {
        $this->model = new ChatbotModel($conn);
    }
    
    /**
     * Xử lý tin nhắn từ người dùng và trả về câu trả lời
     */
    public function processMessage($message, $user_id = 0) {
        // Nếu không có tin nhắn, trả về lỗi
        if (empty($message)) {
            return ['error' => 'Không có tin nhắn'];
        }
        
        // Lưu tin nhắn của người dùng vào cơ sở dữ liệu
        $this->model->saveUserMessage($user_id, $message);
        
        // Kiểm tra xem người dùng có yêu cầu tạo hình ảnh không
        if (preg_match('/(tạo|vẽ|sinh|generate|create|draw).*(hình ảnh|hình|ảnh|image|picture)/i', $message)) {
            $image_data = $this->generateImage($message);
            if (isset($image_data['url'])) {
                $response = "Đây là hình ảnh dựa trên yêu cầu của bạn: " . $image_data['url'];
                $this->model->saveBotResponseWithSource($user_id, $response, 'image', $image_data['url']);
                return ['response' => $response, 'image_url' => $image_data['url']];
            }
        }
        
        // Trích xuất từ khóa chính từ câu hỏi
        $main_keywords = $this->extractMainKeywords($message);
        
        // Phân tích ý định chính của câu hỏi
        $intent = $this->detectIntent($message);
        
        // Kiểm tra các từ khóa phổ biến trước tiên - ưu tiên cao nhất
        if ($intent === 'price_inquiry' || stripos($message, 'giá') !== false || stripos($message, 'bao nhiêu') !== false) {
            // Nếu hỏi về giá
            $response = 'Giá phòng trọ trên Homseeker dao động từ 1.5 triệu đến 10 triệu đồng tùy khu vực và tiện nghi.';
            $this->model->saveBotResponseWithSource($user_id, $response, 'keyword');
            return ['response' => $response];
        }
        
        // Kiểm tra các từ khóa phổ biến khác
        $keyword_response = $this->getKeywordResponse($message);
        if ($keyword_response !== null) {
            $this->model->saveBotResponseWithSource($user_id, $keyword_response, 'keyword');
            return ['response' => $keyword_response];
        }
        
        // Tìm câu trả lời từ FAQ
        $faq_response = $this->model->findFAQResponse($message);
        if ($faq_response !== null) {
            $this->model->saveBotResponseWithSource($user_id, $faq_response, 'faq');
            return ['response' => $faq_response];
        }
        
        // Kiểm tra độ phức tạp của câu hỏi
        $is_complex_question = $this->isComplexQuestion($message);
        
        // Sử dụng API LLM với context từ từ khóa chính
        $response = $this->getResponseFromLLM($message, $main_keywords);
                    $this->model->saveBotResponseWithSource($user_id, $response, 'llm');
        
        return ['response' => $response];
    }
    
    /**
     * Trích xuất từ khóa chính từ câu hỏi
     * Phương thức này sẽ phân tích câu hỏi và trả về các từ khóa quan trọng nhất
     */
    private function extractMainKeywords($message) {
        // Danh sách stop words tiếng Việt cơ bản
        $stop_words = ['là', 'và', 'của', 'có', 'không', 'được', 'các', 'những', 'một', 'để', 'cho', 
                      'trong', 'với', 'tôi', 'bạn', 'anh', 'chị', 'tại', 'sao', 'làm', 'thế', 'nào', 
                      'khi', 'vì', 'từ', 'đến', 'như', 'cần', 'muốn', 'thì', 'mà', 'này', 'đó', 'ai', 
                      'gì', 'nên', 'sẽ', 'đã', 'đang', 'rất', 'làm sao', 'vậy', 'nhé', 'ạ', 'à', 'ư'];
        
        // Chuyển câu hỏi thành chữ thường và loại bỏ dấu câu
        $message = mb_strtolower(trim($message), 'UTF-8');
        $message = preg_replace('/[.,?!;:(){}[\]"\']/', ' ', $message);
        
        // Tách câu thành các từ
        $words = preg_split('/\s+/', $message);
        
        // Loại bỏ stop words
        $filtered_words = array_filter($words, function($word) use ($stop_words) {
            return !in_array($word, $stop_words) && mb_strlen($word, 'UTF-8') > 1;
        });
        
        // Đếm tần suất xuất hiện của các từ
        $word_counts = array_count_values($filtered_words);
        
        // Sắp xếp theo tần suất giảm dần
        arsort($word_counts);
        
        // Lấy tối đa 5 từ khóa quan trọng nhất
        $main_keywords = array_slice(array_keys($word_counts), 0, 5);
        
        // Kết hợp với từ khóa từ lĩnh vực nhà ở
        $housing_keywords = $this->extractKeywords($message);
        
        // Kết hợp và loại bỏ trùng lặp
        return array_unique(array_merge($main_keywords, $housing_keywords));
    }
    
    /**
     * Kiểm tra xem câu hỏi có phức tạp không
     * Câu hỏi phức tạp thường dài, có nhiều mệnh đề, hoặc chứa các từ khóa đặc biệt
     */
    private function isComplexQuestion($message) {
        // Độ dài câu hỏi
        if (str_word_count($message) > 10) {
            return true;
        }
        
        // Kiểm tra các từ khóa chỉ sự so sánh, phân tích
        $complex_keywords = [
            'tại sao', 'vì sao', 'làm sao', 'như thế nào', 'so sánh', 
            'khác nhau', 'giải thích', 'phân tích', 'đánh giá', 
            'ưu điểm', 'nhược điểm', 'lợi ích', 'tốt nhất', 
            'nên chọn', 'tư vấn', 'kinh nghiệm', 'chiến lược'
        ];
        
        foreach ($complex_keywords as $keyword) {
            if (stripos($message, $keyword) !== false) {
                return true;
            }
        }
        
        // Kiểm tra dấu câu phức tạp
        if (substr_count($message, ',') > 1 || 
            substr_count($message, '?') > 1 ||
            (substr_count($message, 'và') > 0 && substr_count($message, 'hoặc') > 0)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Lấy danh sách tất cả các câu hỏi thường gặp
     */
    public function getAllFAQs() {
        return $this->model->getAllFAQs();
    }
    
    /**
     * Thêm câu hỏi mới
     */
    public function addFAQ($question, $answer) {
        if (empty($question) || empty($answer)) {
            return ['error' => 'Vui lòng điền đầy đủ thông tin!'];
        }
        
        $result = $this->model->addFAQ($question, $answer);
        
        if ($result) {
            return ['success' => 'Đã thêm câu hỏi thành công!'];
        } else {
            return ['error' => 'Có lỗi xảy ra khi thêm câu hỏi!'];
        }
    }
    
    /**
     * Cập nhật câu hỏi
     */
    public function updateFAQ($id, $question, $answer) {
        if ($id <= 0 || empty($question) || empty($answer)) {
            return ['error' => 'Vui lòng điền đầy đủ thông tin!'];
        }
        
        $result = $this->model->updateFAQ($id, $question, $answer);
        
        if ($result) {
            return ['success' => 'Đã cập nhật câu hỏi thành công!'];
        } else {
            return ['error' => 'Có lỗi xảy ra khi cập nhật câu hỏi!'];
        }
    }
    
    /**
     * Xóa câu hỏi
     */
    public function deleteFAQ($id) {
        if ($id <= 0) {
            return ['error' => 'Không tìm thấy câu hỏi!'];
        }
        
        $result = $this->model->deleteFAQ($id);
        
        if ($result) {
            return ['success' => 'Đã xóa câu hỏi thành công!'];
        } else {
            return ['error' => 'Có lỗi xảy ra khi xóa câu hỏi!'];
        }
    }
    
    /**
     * Lấy thống kê chat
     */
    public function getChatStats() {
        return $this->model->getChatStats();
    }
    
    /**
     * Lấy lịch sử chat của người dùng
     */
    public function getUserChatHistory($user_id, $limit = 50) {
        if ($user_id <= 0) {
            return ['error' => 'Không tìm thấy người dùng!'];
        }
        
        return $this->model->getUserChatHistory($user_id, $limit);
    }
    
    /**
     * Lấy câu trả lời từ LLM API (OpenAI GPT) với context từ từ khóa
     */
    private function getResponseFromLLM($message, $keywords = []) {
        // API key được cung cấp
        $api_key = "";
        
        // Xây dựng context từ từ khóa
        $context = !empty($keywords) ? "Câu hỏi liên quan đến: " . implode(", ", $keywords) . ". " : "";
        
        // Chuẩn bị dữ liệu gửi đến API
        $data = [
            'model' => 'gpt-4',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Bạn là trợ lý ảo thông minh của Homeseeker, một nền tảng tìm kiếm và cho thuê phòng trọ. Tuân thủ các nguyên tắc sau:
1. Trả lời trực tiếp vào trọng tâm câu hỏi, không lan man.
2. Câu trả lời ngắn gọn, súc tích, đi thẳng vào vấn đề.
3. Không sử dụng các câu mở đầu như "Xin chào", "Tôi hiểu câu hỏi của bạn", v.v.
4. Không dùng các câu kết thúc như "Hy vọng thông tin này hữu ích", "Nếu bạn cần thêm thông tin", v.v.
5. Nếu câu hỏi không rõ ràng, hãy hỏi lại để làm rõ thay vì đưa ra câu trả lời chung chung.
6. Trả lời thân thiện, hữu ích và chuyên nghiệp.
7. Luôn đưa ra thông tin chính xác và cụ thể nhất có thể.

' . $context
                ],
                [
                    'role' => 'user',
                    'content' => $message
                ]
            ],
            'temperature' => 0.5, // Giảm temperature để câu trả lời tập trung hơn
            'max_tokens' => 300 // Giảm độ dài tối đa để câu trả lời ngắn gọn
        ];
        
        // Gửi yêu cầu đến API
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        // Xử lý phản hồi từ API
        if ($response) {
            $response_data = json_decode($response, true);
            if (isset($response_data['choices'][0]['message']['content'])) {
                $content = $response_data['choices'][0]['message']['content'];
                // Loại bỏ các câu mở đầu và kết thúc thông thường
                $content = preg_replace('/^(Xin chào|Chào bạn|Xin chào bạn|Chào|Dạ|Vâng|Thưa bạn|Thưa|Rất vui|Tôi hiểu|Tôi rất vui|Tôi xin|Tôi sẽ|Để trả lời|Theo câu hỏi|Theo yêu cầu|Theo thông tin)[,\.\s]*/i', '', $content);
                $content = preg_replace('/(Hy vọng|Mong rằng|Chúc bạn|Nếu bạn cần|Nếu có|Vui lòng|Bạn có thể|Cảm ơn|Rất vui|Tôi rất vui|Tôi hy vọng|Chúc|Nếu)[^\.]*?(\.|$)/i', '', $content);
                return trim($content);
            }
        }
        
        // Trả về câu trả lời mặc định nếu có lỗi
        return "Tôi không thể trả lời câu hỏi này vào lúc này. Vui lòng thử lại sau.";
    }
    
    /**
     * Trích xuất từ khóa chính từ câu hỏi của người dùng
     */
    private function extractKeywords($message) {
        // Danh sách các từ khóa quan trọng trong lĩnh vực nhà ở
        $housing_keywords = [
            'phòng trọ', 'căn hộ', 'nhà nguyên căn', 'chung cư', 'kí túc xá',
            'giá thuê', 'đặt cọc', 'hợp đồng', 'tiện nghi', 'vị trí',
            'diện tích', 'nội thất', 'điện nước', 'internet', 'máy lạnh',
            'an ninh', 'gần trường', 'gần chợ', 'giao thông', 'sinh viên',
            'người đi làm', 'gia đình', 'đăng tin', 'tìm kiếm', 'đánh giá'
        ];
        
        $found_keywords = [];
        
        // Kiểm tra từng từ khóa trong câu hỏi
        foreach ($housing_keywords as $keyword) {
            if (stripos($message, $keyword) !== false) {
                $found_keywords[] = $keyword;
            }
        }
        
        // Giới hạn số lượng từ khóa trả về
        return array_slice($found_keywords, 0, 3);
    }
    
    /**
     * Tạo hình ảnh từ văn bản sử dụng DALL-E API
     */
    private function generateImage($prompt) {
        // API key được cung cấp (sử dụng chung với GPT)
        $api_key = "";
        
        // Xử lý prompt để làm cho nó phù hợp với việc tạo hình ảnh
        // Loại bỏ các từ như "tạo", "vẽ", "sinh", v.v.
        $cleaned_prompt = preg_replace('/(tạo|vẽ|sinh|generate|create|draw).*(hình ảnh|hình|ảnh|image|picture)/i', '', $prompt);
        $cleaned_prompt = trim($cleaned_prompt);
        
        // Nếu prompt quá ngắn, thêm chi tiết mặc định
        if (strlen($cleaned_prompt) < 10) {
            $cleaned_prompt = "Homseeker, phòng trọ, nhà ở, bất động sản, thiết kế hiện đại, " . $cleaned_prompt;
        }
        
        // Chuẩn bị dữ liệu gửi đến API
        $data = [
            'model' => 'dall-e-3',
            'prompt' => $cleaned_prompt,
            'n' => 1,
            'size' => '1024x1024',
            'quality' => 'standard',
            'response_format' => 'url'
        ];
        
        // Gửi yêu cầu đến API
        $ch = curl_init('https://api.openai.com/v1/images/generations');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        // Xử lý phản hồi từ API
        if ($response) {
            $response_data = json_decode($response, true);
            if (isset($response_data['data'][0]['url'])) {
                return ['url' => $response_data['data'][0]['url']];
            }
        }
        
        // Trả về lỗi nếu không thể tạo hình ảnh
        return ['error' => 'Không thể tạo hình ảnh. Vui lòng thử lại sau.'];
    }
    
    /**
     * Lấy câu trả lời dựa trên từ khóa phổ biến
     */
    private function getKeywordResponse($message) {
        $keywords = [
            'giá' => 'Giá phòng trọ trên Homseeker dao động từ 1.5 triệu đến 10 triệu đồng tùy khu vực và tiện nghi.',
            'đặt cọc' => 'Thông thường, bạn cần đặt cọc 1-2 tháng tiền phòng khi thuê phòng trọ.',
            'đăng ký' => 'Bạn có thể đăng ký tài khoản Homseeker bằng cách nhấn vào nút "Đăng ký" ở góc phải trên cùng của trang web.',
            'đăng nhập' => 'Bạn có thể đăng nhập vào tài khoản Homseeker bằng cách nhấn vào nút "Đăng nhập" ở góc phải trên cùng của trang web.',
            'đăng tin' => 'Để đăng tin cho thuê phòng, bạn cần đăng nhập và chọn "Đăng tin" từ menu chính.',
            'tìm phòng' => 'Bạn có thể tìm phòng bằng cách sử dụng công cụ tìm kiếm ở trang chủ hoặc vào mục "Phòng trọ".',
            'liên hệ' => 'Bạn có thể liên hệ với chủ phòng thông qua thông tin liên hệ được hiển thị trong chi tiết phòng trọ.',
            'thanh toán' => 'Homseeker hỗ trợ nhiều phương thức thanh toán như chuyển khoản ngân hàng, ví điện tử, và thanh toán trực tiếp.',
            'xin chào' => 'Xin chào! Tôi là trợ lý ảo của Homseeker. Tôi có thể giúp gì cho bạn?',
            'hello' => 'Xin chào! Tôi có thể giúp gì cho bạn?',
            'hi' => 'Chào bạn! Tôi có thể giúp gì cho bạn?',
            'còn trống' => 'Bạn vui lòng bấm vào từng phòng để xem trạng thái còn trống. Hệ thống luôn cập nhật theo thời gian thực.',
            'máy lạnh' => 'Hầu hết các phòng đều có máy lạnh. Bạn có thể kiểm tra trong chi tiết phòng để chắc chắn.',
            'vệ sinh riêng' => 'Rất nhiều phòng có vệ sinh riêng. Bạn vui lòng lọc theo tiêu chí "Vệ sinh riêng" để tìm nhanh hơn.',
            'nấu ăn' => 'Có, nhiều phòng cho phép nấu ăn. Bạn hãy xem mô tả chi tiết hoặc chọn bộ lọc "Được nấu ăn".',
            'chỗ để xe' => 'Phòng có chỗ để xe máy và một số nơi có bãi giữ xe ô tô. Thông tin cụ thể hiển thị trên mỗi phòng.',
            'tiền điện' => 'Thông thường từ 3.500đ đến 5.000đ/kWh. Tuy nhiên, mức giá có thể khác tùy từng phòng cụ thể.',
            'đại học' => 'Bạn có thể chọn khu vực gần trường đại học hoặc dùng bản đồ để lọc các phòng gần trường của bạn.',
            'đặt phòng' => 'Bạn cần đăng nhập và nhấn nút "Đặt phòng" trong trang chi tiết. Hệ thống sẽ giữ phòng cho bạn trong 24h.',
            'miễn phí' => 'Việc tìm kiếm và xem phòng là hoàn toàn miễn phí. Chỉ khi bạn đăng phòng mới có một số gói tính phí.',
            'ngắn hạn' => 'Một số phòng có hỗ trợ thuê ngắn hạn (theo tuần hoặc vài ngày). Bạn có thể lọc theo mục "Ngắn hạn".',
            'wifi' => 'Đa số các phòng đều có sẵn wifi. Nếu không, bạn có thể tự đăng ký mạng riêng.',
            'uy tín' => 'Chúng tôi kiểm duyệt kỹ tin đăng, có đánh giá người dùng và cơ chế báo cáo tin giả để đảm bảo an toàn cho bạn.',
            'báo cáo' => 'Bạn có thể bấm nút "Báo cáo tin" trong trang chi tiết phòng. Admin sẽ xử lý trong 24h.',
            'hỗ trợ' => 'Chúng tôi có chatbot 24/7 và hỗ trợ qua email hoặc hotline trong giờ hành chính.',
            'đối tượng' => 'Một số phòng chỉ dành cho sinh viên hoặc nữ. Bạn hãy đọc kỹ phần mô tả hoặc hỏi chủ phòng.',
            'tiện ích' => 'Các phòng trọ trên Homseeker có nhiều tiện ích như máy lạnh, wifi, vệ sinh riêng, chỗ để xe, an ninh 24/7.',
            'an ninh' => 'Hầu hết các khu trọ đều có bảo vệ hoặc camera an ninh. Bạn có thể xem chi tiết trong mô tả phòng.',
            'gần trường' => 'Có nhiều phòng trọ gần các trường đại học. Bạn có thể sử dụng bộ lọc "Gần trường" để tìm kiếm.',
            'gần chợ' => 'Nhiều phòng trọ nằm gần chợ và siêu thị. Bạn có thể sử dụng bản đồ để xem các tiện ích xung quanh.',
            'hợp đồng' => 'Khi thuê phòng, bạn sẽ ký hợp đồng với chủ phòng. Thời hạn thông thường là 6 tháng hoặc 1 năm.',
            'đánh giá' => 'Bạn có thể xem đánh giá của người thuê trước trong phần chi tiết phòng trọ.',
            'tìm người ở ghép' => 'Bạn có thể đăng tin tìm người ở ghép trong mục "Tìm người ở ghép" trên trang chủ.',
            'quận' => 'Bạn có thể tìm phòng theo quận/huyện bằng cách sử dụng bộ lọc khu vực trên trang tìm kiếm.',
            'khu vực' => 'Homseeker có phòng trọ ở hầu hết các khu vực thành phố. Bạn có thể chọn khu vực mong muốn trong bộ lọc.',
            'diện tích' => 'Diện tích phòng trọ thường từ 15m² đến 40m². Bạn có thể lọc theo diện tích mong muốn.',
            'nội thất' => 'Nhiều phòng trọ được trang bị sẵn nội thất cơ bản như giường, tủ, bàn ghế.',
            'đăng ký tạm trú' => 'Chủ phòng sẽ hỗ trợ bạn đăng ký tạm trú khi thuê phòng. Bạn cần cung cấp CCCD/CMND.',
            'tiền nước' => 'Giá nước thường từ 80.000đ đến 100.000đ/người/tháng hoặc tính theo m³ (khoảng 15.000đ-25.000đ/m³).',
            'thủ tục' => 'Thủ tục thuê phòng đơn giản: xem phòng, đặt cọc, ký hợp đồng và thanh toán tiền phòng.',
            'sinh viên' => 'Có nhiều phòng trọ giá rẻ dành cho sinh viên, thường nằm gần các trường đại học.',
            'người đi làm' => 'Có nhiều phòng trọ cao cấp hơn dành cho người đi làm, thường có đầy đủ tiện nghi.',
            'đăng ký gói' => 'Để đăng tin cho thuê, bạn cần đăng ký gói dịch vụ. Chi tiết các gói và giá trong mục "Bảng giá".',
            'thời hạn' => 'Thời hạn hợp đồng thuê phòng thông thường là 6 tháng hoặc 1 năm.',
            'trả phòng' => 'Khi trả phòng, bạn cần báo trước cho chủ phòng ít nhất 1 tháng và thanh toán đầy đủ các khoản phí.',
            'bảo mật' => 'Homseeker cam kết bảo mật thông tin cá nhân của người dùng theo chính sách bảo mật.',
            'quên mật khẩu' => 'Nếu quên mật khẩu, bạn có thể nhấn vào "Quên mật khẩu" tại trang đăng nhập để đặt lại.',
            'xác thực' => 'Để tăng độ tin cậy, bạn nên xác thực tài khoản bằng số điện thoại và email.',
            'lọc phòng' => 'Bạn có thể sử dụng các bộ lọc như giá, diện tích, tiện ích để tìm phòng phù hợp.',
            'so sánh' => 'Bạn có thể thêm phòng vào danh sách yêu thích để so sánh các phòng trọ với nhau.',
            'ưu đãi' => 'Homseeker thường xuyên có các chương trình ưu đãi cho người đăng tin và người thuê phòng.',
            'hướng dẫn' => 'Bạn có thể xem hướng dẫn sử dụng Homseeker trong mục "Trợ giúp" ở cuối trang.'
        ];
        
        // Tìm kiếm từ khóa chính xác
        foreach ($keywords as $key => $value) {
            if (stripos($message, $key) !== false) {
                return $value;
            }
        }
        
        // Nếu không tìm thấy từ khóa chính xác, thử tìm từ khóa tương tự
        $message_words = preg_split('/\s+/', strtolower($message));
        foreach ($keywords as $key => $value) {
            $key_words = preg_split('/\s+/', $key);
            foreach ($key_words as $word) {
                if (strlen($word) > 2 && in_array($word, $message_words)) {
                    return $value;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Phát hiện ý định của người dùng từ tin nhắn
     */
    private function detectIntent($message) {
        $message = mb_strtolower($message, 'UTF-8');
        
        // Phát hiện các ý định phổ biến
        $intents = [
            'price_inquiry' => ['giá', 'bao nhiêu tiền', 'chi phí', 'mất bao nhiêu', 'giá cả', 'giá tiền'],
            'location_inquiry' => ['ở đâu', 'khu vực', 'quận', 'địa chỉ', 'vị trí'],
            'amenities_inquiry' => ['tiện nghi', 'tiện ích', 'có gì', 'máy lạnh', 'wifi', 'vệ sinh'],
            'booking_inquiry' => ['đặt phòng', 'thuê phòng', 'liên hệ', 'đặt cọc', 'hợp đồng'],
            'posting_inquiry' => ['đăng tin', 'đăng phòng', 'đăng bài', 'cho thuê'],
            'account_inquiry' => ['đăng ký', 'đăng nhập', 'tài khoản', 'mật khẩu', 'quên mật khẩu']
        ];
        
        foreach ($intents as $intent => $keywords) {
            foreach ($keywords as $keyword) {
                if (stripos($message, $keyword) !== false) {
                    return $intent;
                }
            }
        }
        
        // Phát hiện ý định dựa trên cấu trúc câu
        if (preg_match('/^(cho|xin|nhờ|vui lòng|hãy|làm sao|làm thế nào).*(hỏi|biết|tìm|kiếm|tra|xem)/i', $message)) {
            return 'information_request';
        }
        
        return 'general_inquiry';
    }
} 