
import axios from 'axios';

export const api = axios.create({
  baseURL: 'http://192.168.68.121/buy-api/',
  timeout: 10000,
  headers: {
    'Content-Type': 'application/json',
  },
});
