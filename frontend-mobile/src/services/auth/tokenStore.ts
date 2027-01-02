import * as SecureStore from 'expo-secure-store';

const KUNCI = 'modutrack_token';

// Salinan di memori supaya interceptor axios tidak perlu membaca penyimpanan tiap permintaan.
let tokenMemori: string | null = null;

export function ambilTokenMemori(): string | null {
  return tokenMemori;
}

export async function muatToken(): Promise<string | null> {
  try {
    tokenMemori = await SecureStore.getItemAsync(KUNCI);
  } catch {
    tokenMemori = null;
  }
  return tokenMemori;
}

export async function simpanToken(token: string): Promise<void> {
  tokenMemori = token;
  await SecureStore.setItemAsync(KUNCI, token);
}

export async function hapusToken(): Promise<void> {
  tokenMemori = null;
  try {
    await SecureStore.deleteItemAsync(KUNCI);
  } catch {
    // tidak ada yang perlu dilakukan; token memori sudah dikosongkan
  }
}
