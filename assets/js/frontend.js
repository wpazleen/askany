jQuery(document).ready(function($) {
    // Chat widget functionality
    $(".askany-chat-widget").each(function() {
        var $widget = $(this);
        var $toggle = $widget.find(".askany-chat-toggle");
        var $container = $widget.find(".askany-chat-container");
        var $messagesContainer = $widget.find(".askany-chat-messages");
        
        // Generate or get unique user ID
        
        function addMessage(text, isUser, isProduct) {
            var messageClass = isUser ? "user-message" : "assistant-message";
            var $message = $(
                '<div class="chat-message ' + messageClass + '">' +
                '<div class="message-bubble' + (isProduct ? ' product-message' : '') + '">' + text + '</div>' +
                '</div>'
            );
            
            $messagesContainer.append($message);
            $messagesContainer.scrollTop($messagesContainer[0].scrollHeight);
            
            // Save message to local storage
            var messages = loadMessagesFromLocalStorage();
            messages.push({
                text: text,
                isUser: isUser,
                isProduct: isProduct || false,
                timestamp: new Date().getTime()
            });
            saveMessagesToLocalStorage(messages);
        }

        
        // Handle attachment button (placeholder for future implementation)
        $widget.find(".attachment-btn").on("click", function() {
            // Placeholder for attachment functionality
            addMessage("File attachments are not supported yet.", false, false);
        });
    });
});