const RATE_LIMIT_PATTERNS = [
  /usage\s+limit/i,
  /rate\s+limit/i,
  /quota\s+exceeded/i,
  /retry\s+after/i,
  /try\s+again\s+after/i,
  /try\s+again\s+at/i,
];

const MONTHS: Record<string, number> = {
  january: 1,
  jan: 1,
  february: 2,
  feb: 2,
  march: 3,
  mar: 3,
  april: 4,
  apr: 4,
  may: 5,
  june: 6,
  jun: 6,
  july: 7,
  jul: 7,
  august: 8,
  aug: 8,
  september: 9,
  sep: 9,
  sept: 9,
  october: 10,
  oct: 10,
  november: 11,
  nov: 11,
  december: 12,
  dec: 12,
};

const TIMEZONE_OFFSETS: Record<string, string> = {
  "Asia/Ho_Chi_Minh": "+07:00",
};

export interface RateLimitDetection {
  limited: boolean;
  retryAt?: string | null;
}

export function detectRateLimit(output: string, timezone: string): RateLimitDetection {
  if (!RATE_LIMIT_PATTERNS.some((pattern) => pattern.test(output))) {
    return { limited: false };
  }

  return {
    limited: true,
    retryAt: parseRetryAt(output, timezone),
  };
}

export function parseRetryAt(output: string, timezone: string): string | null {
  const match = output.match(
    /\b(Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|Jun(?:e)?|Jul(?:y)?|Aug(?:ust)?|Sep(?:t|tember)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?)\s+(\d{1,2})(?:st|nd|rd|th)?,\s+(\d{4})\s+(\d{1,2}):(\d{2})\s*(AM|PM)\b/i,
  );

  if (!match) {
    return null;
  }

  const [, monthName, dayRaw, yearRaw, hourRaw, minuteRaw, meridiem] = match;
  const month = MONTHS[monthName.toLowerCase()];
  const day = Number(dayRaw);
  const year = Number(yearRaw);
  let hour = Number(hourRaw);
  const minute = Number(minuteRaw);

  if (!month || day < 1 || day > 31 || hour < 1 || hour > 12 || minute < 0 || minute > 59) {
    return null;
  }

  if (meridiem.toUpperCase() === "PM" && hour !== 12) {
    hour += 12;
  }

  if (meridiem.toUpperCase() === "AM" && hour === 12) {
    hour = 0;
  }

  const offset = TIMEZONE_OFFSETS[timezone];
  if (!offset) {
    return null;
  }

  return `${year.toString().padStart(4, "0")}-${month.toString().padStart(2, "0")}-${day
    .toString()
    .padStart(2, "0")}T${hour.toString().padStart(2, "0")}:${minute.toString().padStart(2, "0")}:00${offset}`;
}
