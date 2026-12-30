/** "in_progress" becomes "In progress". */
export const readable = (value: string) => value.charAt(0).toUpperCase() + value.slice(1).replaceAll('_', ' ');
