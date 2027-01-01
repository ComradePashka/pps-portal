import { price } from '../money';

export default function GoalProgress({ collected, target }: { collected: number; target: number }) {
    const text = `${price(collected)} of ${price(target)}`;
    const percent = Math.min(100, (collected / target) * 100);

    return (
        <div>
            <div role="progressbar" aria-label="Collected" aria-valuemin={0} aria-valuemax={100} aria-valuenow={Math.round(percent)} aria-valuetext={text} className="mb-2 h-3 overflow-hidden rounded-sm border border-(--line)">
                <div className="h-full bg-(--accent)" style={{ width: `${percent}%` }} />
            </div>
            <p>{text}</p>
        </div>
    );
}
