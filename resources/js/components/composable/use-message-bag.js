import { notify } from './useNotifier';

export default function useMessageBag() {

	function notifyBag(message, type = 'success') {
		const messageData = resolveMessage(message, type);
		notify(messageData, type);
	}

	const resolveMessage = (message, type) => {
		let messageString = message;
		if (type === 'error') {
			messageString = message?.response?.data?.message
				? message.response.data.message
				: message.message;
		}
		return messageString;
	};

	return { notifyBag };
}